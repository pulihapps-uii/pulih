<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = [
            'nik' => fn (string $value) => trim($value),
            'nama_lengkap' => fn (string $value) => Str::squish($value),
            'email' => fn (string $value) => Str::lower(trim($value)),
            // Petugas boleh mengetik "0812-3456 7890"; yang disimpan hanya angkanya.
            'no_hp' => fn (string $value) => preg_replace('/[\s\-().]/', '', $value),
        ];

        foreach ($clean as $field => $normalize) {
            if (is_string($this->input($field))) {
                $this->merge([$field => $normalize($this->input($field))]);
            }
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'nik' => ['bail', 'required', 'digits:16', 'unique:patients,nik'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:patients,email'],
            'no_hp' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'alamat' => ['required', 'string', 'max:1000'],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute terlalu panjang.',
            'nik.digits' => 'NIK harus 16 angka.',
            'nik.unique' => 'NIK ini sudah terdaftar.',
            'email.email' => 'Format email tidak benar.',
            'email.unique' => 'Email ini sudah dipakai pasien lain.',
            'no_hp.regex' => 'No. HP harus 8 sampai 15 angka.',
            'tanggal_lahir.date_format' => 'Tanggal Lahir tidak dikenali.',
            'tanggal_lahir.after' => 'Tanggal Lahir tidak masuk akal.',
            'tanggal_lahir.before_or_equal' => 'Tanggal Lahir tidak boleh melewati hari ini.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'nama_lengkap' => 'Nama Lengkap',
            'tanggal_lahir' => 'Tanggal Lahir',
            'email' => 'Email',
            'no_hp' => 'No. HP',
            'alamat' => 'Alamat',
            'catatan_admin' => 'Catatan',
        ];
    }
}
