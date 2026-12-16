<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'id_pasien' => ['required', 'integer', 'exists:patients,id'],
            'tanggal_kontrol' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'waktu_kontrol' => ['required', 'date_format:H:i'],
            'poli_layanan' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute terlalu panjang.',
            'id_pasien.integer' => 'Pilih pasien dari daftar.',
            'id_pasien.exists' => 'Pasien tidak ditemukan.',
            'tanggal_kontrol.date_format' => 'Tanggal Kontrol tidak dikenali.',
            'tanggal_kontrol.after_or_equal' => 'Tanggal Kontrol tidak boleh sebelum hari ini.',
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
