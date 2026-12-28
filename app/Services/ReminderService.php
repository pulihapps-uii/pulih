<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\ControlReminderMail;
use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mencatat dan mengirim reminder. Setiap percobaan tercatat beserta statusnya (BR-07).
 */
class ReminderService
{
    /** Reminder `queued` yang dibuat lebih lama dari ini dianggap terputus prosesnya. */
    private const STUCK_AFTER_MINUTES = 5;

    public function send(Admin $admin, Patient $patient, ?ControlSchedule $schedule, string $subject, string $message): EmailReminder
    {
        // Dicatat sebelum dikirim, supaya tetap ada jejak bila proses terputus.
        $reminder = EmailReminder::query()->create([
            'id_admin' => $admin->id,
            'id_pasien' => $patient->id,
            'id_jadwal' => $schedule?->id,
            'subjek' => $subject,
            'isi_pesan' => $message,
            'email_tujuan' => $patient->email,
            'status_kirim' => EmailReminder::STATUS_QUEUED,
        ]);

        return $this->deliver($reminder);
    }

    /**
     * Kirim ulang reminder yang gagal, atau yang tertahan `queued` lebih dari 5 menit.
     * Null bila belum boleh, atau sedang dikirim ulang oleh klik lain.
     */
    public function resend(EmailReminder $reminder): ?EmailReminder
    {
        // Kunci dipegang selama pengiriman, jadi dua klik bersamaan tidak mengirim dua email.
        // Bila proses terputus sebelum kunci dilepas, kuncinya kedaluwarsa sendiri.
        $lock = Cache::lock("reminder-resend:{$reminder->id}", self::STUCK_AFTER_MINUTES * 60);

        if (! $lock->get()) {
            return null;
        }

        try {
            // Dibaca ulang setelah terkunci, karena klik sebelumnya mungkin sudah mengubah statusnya.
            $reminder->refresh();

            $stuck = $reminder->status_kirim === EmailReminder::STATUS_QUEUED
                && $reminder->created_at->lt(now()->subMinutes(self::STUCK_AFTER_MINUTES));

            if ($reminder->status_kirim !== EmailReminder::STATUS_FAILED && ! $stuck) {
                return null;
            }

            // Pakai email pasien yang tercatat sekarang, bila sudah diperbaiki sejak kegagalan.
            $reminder->update([
                'status_kirim' => EmailReminder::STATUS_QUEUED,
                'email_tujuan' => $reminder->patient->email,
            ]);

            return $this->deliver($reminder);
        } finally {
            $lock->release();
        }
    }

    private function deliver(EmailReminder $reminder): EmailReminder
    {
        try {
            Mail::to($reminder->email_tujuan)->send(new ControlReminderMail($reminder));
        } catch (Throwable $exception) {
            report($exception);
            $reminder->update(['status_kirim' => EmailReminder::STATUS_FAILED, 'dikirim_pada' => null]);

            return $reminder;
        }

        $reminder->update(['status_kirim' => EmailReminder::STATUS_SENT, 'dikirim_pada' => now()]);

        return $reminder;
    }
}
