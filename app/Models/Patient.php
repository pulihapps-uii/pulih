<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Patient extends Authenticatable
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    // Login tanpa kata sandi dan tanpa "ingat saya", jadi tidak ada kolom remember_token.
    protected $rememberTokenName = '';

    // Catatan administrasi hanya untuk petugas, jangan ikut saat data diubah ke JSON.
    protected $hidden = [
        'catatan_admin',
    ];

    protected $fillable = [
        'id_admin',
        'nik',
        'nama_lengkap',
        'tanggal_lahir',
        'email',
        'no_hp',
        'alamat',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            // Format eksplisit agar tanggal tidak bergeser oleh zona waktu saat diserialisasi ke JSON.
            'tanggal_lahir' => 'date:Y-m-d',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin');
    }

    /** @return HasOne<PatientAccount, $this> */
    public function account(): HasOne
    {
        return $this->hasOne(PatientAccount::class, 'id_pasien');
    }

    /** @return HasMany<ControlSchedule, $this> */
    public function controlSchedules(): HasMany
    {
        return $this->hasMany(ControlSchedule::class, 'id_pasien');
    }

    /** @return HasMany<EmailReminder, $this> */
    public function emailReminders(): HasMany
    {
        return $this->hasMany(EmailReminder::class, 'id_pasien');
    }
}
