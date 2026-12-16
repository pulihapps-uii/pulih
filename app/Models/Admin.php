<?php

namespace App\Models;

use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admin extends Model
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory;

    protected $fillable = [
        'google_id',
        'nama',
        'email',
        'avatar',
    ];

    /** @return HasMany<Patient, $this> */
    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class, 'id_admin');
    }

    /** @return HasMany<ControlSchedule, $this> */
    public function controlSchedules(): HasMany
    {
        return $this->hasMany(ControlSchedule::class, 'id_admin');
    }

    /** @return HasMany<EmailReminder, $this> */
    public function emailReminders(): HasMany
    {
        return $this->hasMany(EmailReminder::class, 'id_admin');
    }
}
