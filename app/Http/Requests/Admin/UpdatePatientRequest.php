<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

/** Aturannya sama dengan registrasi, kecuali NIK dan email milik pasien ini sendiri boleh tetap. */
class UpdatePatientRequest extends StorePatientRequest
{
    public function rules(): array
    {
        $patient = $this->route('patient');
        $rules = parent::rules();

        $rules['nik'] = ['bail', 'required', 'digits:16', Rule::unique('patients', 'nik')->ignore($patient)];
        $rules['email'] = ['bail', 'required', 'string', 'email', 'max:255', Rule::unique('patients', 'email')->ignore($patient)];

        return $rules;
    }
}
