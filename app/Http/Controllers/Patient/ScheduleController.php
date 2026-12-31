<?php

declare(strict_types=1);

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Concerns\RendersPage;
use App\Models\ControlSchedule;
use App\Models\ScheduleChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ScheduleController
{
    use RendersPage;

    /**
     * Tanpa parameter: semua jadwal mendatang. `?date=` satu tanggal, `?week=` satu minggu.
     * Strip kalender selalu menampilkan minggu dari tanggal terpilih.
     */
    public function index(Request $request): View|JsonResponse
    {
        $patient = $request->user('patient');
        $date = $this->parseDate($request->query('date'));
        $week = $this->parseDate($request->query('week'));

        // Tanpa format ini, tanggal WIB tampak mundur sehari di JSON karena diubah ke UTC.
        // Pengaturannya ikut terbawa ke tanggal-tanggal di strip kalender.
        $selectedDate = ($date ?? $week ?? today())->copy()->settings(['toJsonFormat' => 'Y-m-d']);
        $weekStart = $selectedDate->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $scheduled = fn () => $patient->controlSchedules()
            ->where('status', ControlSchedule::STATUS_SCHEDULED)
            ->orderBy('tanggal_kontrol')
            ->orderBy('waktu_kontrol');

        $inWeek = $scheduled()
            ->whereDate('tanggal_kontrol', '>=', $weekStart)
            ->whereDate('tanggal_kontrol', '<=', $weekEnd)
            ->get();

        $schedules = match (true) {
            $date !== null => $scheduled()->whereDate('tanggal_kontrol', $date)->get(),
            $week !== null => $inWeek,
            default => $patient->controlSchedules()->upcoming()->get(),
        };

        $datesWithSchedule = $inWeek->map(fn (ControlSchedule $schedule) => $schedule->tanggal_kontrol->toDateString());

        $weekDays = collect(range(0, 6))->map(function (int $offset) use ($weekStart, $selectedDate, $datesWithSchedule) {
            $day = $weekStart->copy()->addDays($offset);

            return [
                'date' => $day,
                'isSelected' => $day->isSameDay($selectedDate),
                'isToday' => $day->isToday(),
                'hasSchedule' => $datesWithSchedule->contains($day->toDateString()),
            ];
        });

        // Untuk kalender sebulan penuh: tanggal yang punya jadwal di bulan terpilih.
        $monthDates = $scheduled()
            ->whereDate('tanggal_kontrol', '>=', $selectedDate->copy()->startOfMonth())
            ->whereDate('tanggal_kontrol', '<=', $selectedDate->copy()->endOfMonth())
            ->get()
            ->map(fn (ControlSchedule $schedule) => $schedule->tanggal_kontrol->toDateString())
            ->values();

        return $this->page('patient.schedules.index', compact('patient', 'selectedDate', 'weekDays', 'schedules', 'monthDates'));
    }

    public function show(Request $request, string $schedule): View|JsonResponse
    {
        $patient = $request->user('patient');

        // Dicari hanya di antara jadwal milik pasien ini, jadi milik orang lain menghasilkan 404 (BR-05).
        $schedule = $patient->controlSchedules()->findOrFail($schedule);

        $reminders = $schedule->emailReminders()
            ->where('id_pasien', $patient->id)
            ->latest()
            ->latest('id')
            ->get();

        // Hanya permintaan terakhir yang ditampilkan.
        $changeRequest = $schedule->changeRequests()->latest()->latest('id')->first();
        $canRequestChange = $schedule->canBeChangedByPatient()
            && $changeRequest?->status !== ScheduleChangeRequest::STATUS_PENDING;

        return $this->page('patient.schedules.show', compact('patient', 'schedule', 'reminders', 'changeRequest', 'canRequestChange'));
    }

    /** Tanggal `Y-m-d` yang sah, atau null bila kosong atau ngawur. */
    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return Carbon::createFromDate((int) $parts[1], (int) $parts[2], (int) $parts[3])->startOfDay();
    }
}
