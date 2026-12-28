<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RendersPage;
use App\Http\Requests\Admin\SendReminderRequest;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use App\Services\ReminderService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReminderController
{
    use RendersPage;

    public function __construct(private readonly ReminderService $reminderService) {}

    public function index(Request $request): View|JsonResponse
    {
        $status = $request->query('status');
        $status = in_array($status, [
            EmailReminder::STATUS_QUEUED,
            EmailReminder::STATUS_SENT,
            EmailReminder::STATUS_FAILED,
        ], true) ? $status : null;

        $reminders = EmailReminder::query()
            ->with(['patient', 'admin', 'controlSchedule'])
            ->when($status, fn (Builder $query) => $query->where('status_kirim', $status))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Untuk form: tiap pasien beserta jadwal mendatangnya.
        $patients = Patient::query()
            ->with(['controlSchedules' => fn ($query) => $query->upcoming()])
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'email']);

        $templates = config('pulih.reminder_templates');

        return $this->page('admin.reminders.index', compact('patients', 'reminders', 'templates', 'status'));
    }

    public function send(SendReminderRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $reminder = $this->reminderService->send(
            $request->user('admin'),
            Patient::query()->findOrFail($data['id_pasien']),
            isset($data['id_jadwal']) ? ControlSchedule::query()->findOrFail($data['id_jadwal']) : null,
            $data['subjek'],
            $data['isi_pesan'],
        );

        return $this->result($reminder);
    }

    public function resend(EmailReminder $reminder): RedirectResponse
    {
        $schedule = $reminder->controlSchedule;

        // Jangan mengingatkan jadwal yang sudah selesai, batal, atau lewat.
        if ($schedule && ($schedule->status !== ControlSchedule::STATUS_SCHEDULED || $schedule->tanggal_kontrol->lt(today()))) {
            return $this->back('error', 'Jadwal pada reminder ini sudah tidak berlaku. Buat reminder baru.');
        }

        $result = $this->reminderService->resend($reminder);

        return $result
            ? $this->result($result)
            : $this->back('error', 'Hanya reminder yang gagal, atau yang antre lebih dari 5 menit, yang bisa dikirim ulang. Bila sedang dikirim, tunggu sebentar.');
    }

    private function result(EmailReminder $reminder): RedirectResponse
    {
        return $reminder->status_kirim === EmailReminder::STATUS_SENT
            ? $this->back('success', "Reminder terkirim ke {$reminder->email_tujuan}.")
            : $this->back('error', "Reminder ke {$reminder->email_tujuan} gagal dikirim. Periksa pengaturan email, lalu kirim ulang.");
    }

    private function back(string $type, string $message): RedirectResponse
    {
        return redirect()->route('admin.reminders.index')->with($type, $message);
    }
}
