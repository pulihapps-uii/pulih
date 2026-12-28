<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Support\Arr;

/** Ubah jadwal: pasiennya tidak bisa diganti. Salah pasien berarti batalkan lalu buat baru. */
class UpdateScheduleRequest extends StoreScheduleRequest
{
    public function rules(): array
    {
        return Arr::except(parent::rules(), 'id_pasien');
    }
}
