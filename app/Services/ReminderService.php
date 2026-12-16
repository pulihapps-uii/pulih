<?php

namespace App\Services;

use App\Mail\ControlReminderMail;
use App\Models\Admin;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mencatat dan mengirim reminder. Setiap percobaan tercatat beserta statusnya (BR-07).
 */
class ReminderService
{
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
     * Kirim ulang reminder yang gagal. Null bila statusnya bukan (atau sudah tidak lagi) `failed`.
     */
    public function resend(EmailReminder $reminder): ?EmailReminder
    {
        // Diklaim dalam satu query, jadi dua klik bersamaan tidak mengirim dua email.
        $claimed = EmailReminder::query()
            ->whereKey($reminder->id)
            ->where('status_kirim', EmailReminder::STATUS_FAILED)
            ->update(['status_kirim' => EmailReminder::STATUS_QUEUED]);

        if ($claimed === 0) {
            return null;
        }

        $reminder->refresh();

        // Pakai email pasien yang tercatat sekarang, bila sudah diperbaiki sejak kegagalan.
        $reminder->update(['email_tujuan' => $reminder->patient->email]);

        return $this->deliver($reminder);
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
