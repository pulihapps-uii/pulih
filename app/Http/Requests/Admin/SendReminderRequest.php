<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\ControlSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SendReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Subjek email harus satu baris.
        if (is_string($this->input('subjek'))) {
            $this->merge(['subjek' => Str::squish($this->input('subjek'))]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'id_pasien' => ['bail', 'required', 'integer', 'exists:patients,id'],
            // Jadwal harus milik pasien tersebut, masih terjadwal, dan belum lewat.
            'id_jadwal' => ['nullable', 'integer', Rule::exists('control_schedules', 'id')->where(fn ($query) => $query
                ->where('id_pasien', $this->integer('id_pasien'))
                ->where('status', ControlSchedule::STATUS_SCHEDULED)
                ->whereDate('tanggal_kontrol', '>=', today()->toDateString()))],
            'subjek' => ['required', 'string', 'max:150'],
            'isi_pesan' => ['required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'id_pasien.integer' => 'Pilih pasien dari daftar.',
            'id_pasien.exists' => 'Pasien tidak ditemukan.',
            'id_jadwal.integer' => 'Pilih jadwal dari daftar.',
            'id_jadwal.exists' => 'Jadwal itu bukan jadwal mendatang milik pasien yang dipilih.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'id_pasien' => 'Pasien',
            'id_jadwal' => 'Jadwal',
            'subjek' => 'Subjek',
            'isi_pesan' => 'Isi pesan',
        ];
    }
}
