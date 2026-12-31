<?php

declare(strict_types=1);

namespace App\Http\Requests\Patient;

use App\Models\ControlSchedule;
use App\Models\ScheduleChangeRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreScheduleChangeRequest extends FormRequest
{
    private ?ControlSchedule $ownSchedule = null;

    public function authorize(): bool
    {
        // Sebelum validasi, supaya jadwal milik orang lain langsung 404 (BR-05).
        $this->ownSchedule();

        return true;
    }

    /** Dicari hanya di antara jadwal milik pasien yang login. */
    public function ownSchedule(): ControlSchedule
    {
        return $this->ownSchedule ??= $this->user('patient')->controlSchedules()->findOrFail($this->route('schedule'));
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $exclude = 'exclude_if:jenis,'.ScheduleChangeRequest::TYPE_CANCEL;

        $batas = today()->addMonthsNoOverflow(config('pulih.maks_bulan_kontrol'))->toDateString();

        return [
            'jenis' => ['required', Rule::in([ScheduleChangeRequest::TYPE_RESCHEDULE, ScheduleChangeRequest::TYPE_CANCEL])],
            'tanggal_baru' => [$exclude, 'required', 'date_format:Y-m-d', 'after_or_equal:today', "before_or_equal:{$batas}"],
            'waktu_baru' => [$exclude, 'required', 'date_format:H:i'],
            'alasan' => ['required', 'string', 'max:500'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->input('jenis') !== ScheduleChangeRequest::TYPE_RESCHEDULE
                || $validator->errors()->hasAny(['tanggal_baru', 'waktu_baru'])) {
                return;
            }

            $schedule = $this->ownSchedule();
            $date = $this->input('tanggal_baru');
            $time = $this->input('waktu_baru');

            if (Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}")->isPast()) {
                $validator->errors()->add('waktu_baru', 'Jam yang dipilih sudah lewat.');
            } elseif ($date === $schedule->tanggal_kontrol->toDateString() && $time === $schedule->waktu_kontrol) {
                $validator->errors()->add('waktu_baru', 'Pilih tanggal atau jam yang berbeda dari jadwal sekarang.');
            } elseif (ControlSchedule::hasClash($schedule->id_pasien, $date, $time, $schedule->id)) {
                $validator->errors()->add('waktu_baru', 'Anda sudah punya jadwal lain pada tanggal dan jam tersebut.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute terlalu panjang.',
            'jenis.in' => 'Jenis permintaan tidak dikenali.',
            'tanggal_baru.date_format' => 'Tanggal baru tidak dikenali.',
            'tanggal_baru.after_or_equal' => 'Tanggal baru tidak boleh sebelum hari ini.',
            'tanggal_baru.before_or_equal' => 'Tanggal baru paling jauh '.config('pulih.maks_bulan_kontrol').' bulan dari hari ini.',
            'waktu_baru.date_format' => 'Jam baru harus berformat 08:30.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'jenis' => 'Jenis permintaan',
            'tanggal_baru' => 'Tanggal baru',
            'waktu_baru' => 'Jam baru',
            'alasan' => 'Alasan',
        ];
    }
}
