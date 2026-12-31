<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\ControlSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Aturan jadwal baru, dipakai form admin dan POST /api/jadwal. */
class StoreScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        // Jadwal lama boleh tetap memakai polinya walau tidak ada di daftar.
        $poli = array_filter([...config('pulih.poli'), $this->route('schedule')?->poli_layanan]);

        $batas = today()->addMonthsNoOverflow(config('pulih.maks_bulan_kontrol'))->toDateString();

        return [
            'id_pasien' => ['required', 'integer', 'exists:patients,id'],
            'tanggal_kontrol' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', "before_or_equal:{$batas}"],
            'waktu_kontrol' => ['required', 'date_format:H:i'],
            'poli_layanan' => ['required', 'string', Rule::in($poli)],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Pemeriksaan yang butuh tanggal dan jam sekaligus, dijalankan setelah rules().
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['id_pasien', 'tanggal_kontrol', 'waktu_kontrol'])) {
                return;
            }

            $tanggal = $this->input('tanggal_kontrol');
            $jam = $this->input('waktu_kontrol');

            if (Carbon::createFromFormat('Y-m-d H:i', "{$tanggal} {$jam}")->isPast()) {
                $validator->errors()->add('waktu_kontrol', 'Jam Kontrol sudah lewat.');

                return;
            }

            // Hanya ada saat mengubah jadwal; pasiennya diambil dari jadwal itu.
            $schedule = $this->route('schedule');

            $bentrok = ControlSchedule::hasClash(
                (int) ($schedule?->id_pasien ?? $this->integer('id_pasien')), $tanggal, $jam, $schedule?->id,
            );

            if ($bentrok) {
                $validator->errors()->add('waktu_kontrol', 'Pasien ini sudah punya jadwal pada tanggal dan jam tersebut.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute terlalu panjang.',
            'poli_layanan.in' => 'Pilih Poli/Layanan dari daftar.',
            'id_pasien.integer' => 'Pilih pasien dari daftar.',
            'id_pasien.exists' => 'Pasien tidak ditemukan.',
            'tanggal_kontrol.date_format' => 'Tanggal Kontrol tidak dikenali.',
            'tanggal_kontrol.after_or_equal' => 'Tanggal Kontrol tidak boleh sebelum hari ini.',
            'tanggal_kontrol.before_or_equal' => 'Tanggal Kontrol paling jauh '.config('pulih.maks_bulan_kontrol').' bulan dari hari ini.',
            'waktu_kontrol.date_format' => 'Jam Kontrol harus berformat 08:30.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'id_pasien' => 'Pasien',
            'tanggal_kontrol' => 'Tanggal Kontrol',
            'waktu_kontrol' => 'Jam Kontrol',
            'poli_layanan' => 'Poli/Layanan',
            'catatan' => 'Catatan',
        ];
    }
}
