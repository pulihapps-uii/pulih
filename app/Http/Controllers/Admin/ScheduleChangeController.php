<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\ScheduleChangeRequest;
use App\Services\ScheduleChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScheduleChangeController
{
    public function __construct(private readonly ScheduleChangeService $service) {}

    public function approve(Request $request, ScheduleChangeRequest $changeRequest): RedirectResponse
    {
        $admin = $request->user('admin');
        $problem = $this->service->approve($changeRequest, $admin);

        if ($problem !== null) {
            return redirect()->route('admin.schedules.index')->with('error', $problem);
        }

        return $this->notifyAndReturn($changeRequest->refresh(), $admin, 'Permintaan disetujui dan jadwal diperbarui.');
    }

    public function reject(Request $request, ScheduleChangeRequest $changeRequest): RedirectResponse
    {
        $data = $request->validate(
            ['catatan_admin' => ['nullable', 'string', 'max:500']],
            ['catatan_admin.max' => 'Catatan terlalu panjang.'],
        );
        $admin = $request->user('admin');

        if (! $this->service->reject($changeRequest, $admin, $data['catatan_admin'] ?? null)) {
            return redirect()->route('admin.schedules.index')->with('error', 'Permintaan ini sudah diputuskan.');
        }

        return $this->notifyAndReturn($changeRequest->refresh(), $admin, 'Permintaan ditolak. Jadwal tidak berubah.');
    }

    /** Email dikirim setelah keputusan tersimpan, jadi kegagalan email tidak membatalkan keputusan. */
    private function notifyAndReturn(ScheduleChangeRequest $change, Admin $admin, string $message): RedirectResponse
    {
        $back = redirect()->route('admin.schedules.index');

        return $this->service->notify($change, $admin)
            ? $back->with('success', "{$message} Pasien sudah diberi tahu lewat email.")
            : $back->with('success', $message)
                ->with('warning', 'Email pemberitahuan gagal terkirim. Kirim ulang dari halaman Reminder Email.');
    }
}
