<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class PatientLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama_lengkap'))) {
            $this->merge(['nama_lengkap' => Str::squish($this->input('nama_lengkap'))]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Silakan isi Nama Lengkap Anda.',
            'nama_lengkap.string' => 'Nama Lengkap tidak dikenali.',
            'nama_lengkap.max' => 'Nama Lengkap terlalu panjang.',
            'tanggal_lahir.required' => 'Silakan isi Tanggal Lahir Anda.',
            'tanggal_lahir.date_format' => 'Tanggal Lahir tidak dikenali. Silakan pilih dari kalender.',
            'tanggal_lahir.before_or_equal' => 'Tanggal Lahir tidak boleh melewati hari ini.',
        ];
    }
}
