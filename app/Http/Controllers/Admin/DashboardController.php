<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RendersPage;
use App\Models\ControlSchedule;
use App\Models\EmailReminder;
use App\Models\Patient;
use App\Support\DashboardCharts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class DashboardController
{
    use RendersPage;

    public function __invoke(DashboardCharts $charts): View|JsonResponse
    {
        $reminders = EmailReminder::query()
            ->selectRaw('status_kirim, count(*) as total')
            ->groupBy('status_kirim')
            ->pluck('total', 'status_kirim');

        return $this->page('admin.dashboard', [
            'patientCount' => Patient::query()->count(),
            'activeScheduleCount' => ControlSchedule::query()->where('status', ControlSchedule::STATUS_SCHEDULED)->count(),
            'reminderCounts' => [
                EmailReminder::STATUS_QUEUED => (int) ($reminders[EmailReminder::STATUS_QUEUED] ?? 0),
                EmailReminder::STATUS_SENT => (int) ($reminders[EmailReminder::STATUS_SENT] ?? 0),
                EmailReminder::STATUS_FAILED => (int) ($reminders[EmailReminder::STATUS_FAILED] ?? 0),
            ],
            'charts' => $charts->toArray(),
            'upcomingSchedules' => ControlSchedule::query()->upcoming()->with('patient')->limit(5)->get(),
            'recentReminders' => EmailReminder::query()->with('patient')->latest()->latest('id')->limit(5)->get(),
        ]);
    }
}
