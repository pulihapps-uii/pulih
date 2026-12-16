<?php

namespace App\Mail;

use App\Models\EmailReminder;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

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
            'patientName' => $this->reminder->patient->nama_lengkap,
            'messageText' => $this->reminder->isi_pesan,
            'scheduleDate' => $schedule?->tanggal_kontrol->locale('id')->translatedFormat('l, j F Y'),
            'scheduleTime' => $schedule?->waktu_kontrol,
            'faskes' => config('pulih.faskes'),
            'portalUrl' => route('patient.login'),
        ]);
    }
}
