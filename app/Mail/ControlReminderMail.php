<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\EmailReminder;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class ControlReminderMail extends Mailable
{
    public function __construct(public readonly EmailReminder $reminder) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->reminder->subjek);
    }

    public function content(): Content
    {
        $schedule = $this->reminder->controlSchedule;

        // Hanya tanggal dan jam. Poli dan catatan jadwal bisa mengungkap penyakit (BR-06).
        return new Content(view: 'emails.control-reminder', with: [
            'heading' => $this->reminder->subjek,
            'patientName' => $this->reminder->patient->nama_lengkap,
            'messageText' => $this->reminder->isi_pesan,
            'scheduleDate' => $schedule?->tanggal_kontrol->locale('id')->translatedFormat('l, j F Y'),
            'scheduleTime' => $schedule?->waktu_kontrol,
            'faskes' => config('pulih.faskes'),
            'portalUrl' => route('patient.login'),
        ]);
    }

    /** Isian template EmailJS ({{to_name}}, {{schedule_date}}, dst.), dibaca oleh EmailJsTransport. */
    public function headers(): Headers
    {
        $schedule = $this->reminder->controlSchedule;
        $faskes = config('pulih.faskes');

        return new Headers(text: ['X-EmailJS-Params' => json_encode([
            'to_name' => $this->reminder->patient->nama_lengkap,
            'message' => $this->reminder->isi_pesan,
            'reference_code' => 'REM-'.str_pad((string) $this->reminder->id, 6, '0', STR_PAD_LEFT),
            'sent_date' => now()->locale('id')->translatedFormat('j F Y, H:i'),
            'schedule_date' => $schedule?->tanggal_kontrol->locale('id')->translatedFormat('l, j F Y') ?? '-',
            'schedule_time' => $schedule?->waktu_kontrol ? substr($schedule->waktu_kontrol, 0, 5).' WIB' : '-',
            // Poli tidak dikirim lewat email karena bisa mengungkap penyakit (BR-06).
            'schedule_poli' => 'Lihat di web PULIH',
            'portal_url' => route('patient.login'),
            'facility_name' => $faskes['nama'] ?? 'PULIH',
            'facility_address' => ($faskes['alamat'] ?? null) ?: '-',
            'facility_phone' => ($faskes['telepon'] ?? null) ?: '-',
            'facility_hours' => ($faskes['jam'] ?? null) ?: '-',
        ])]);
    }
}
