<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PatientAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientAccount extends Model
{
    /** @use HasFactory<PatientAccountFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    // Tabel ini memakai `dibuat_otomatis_pada`, bukan created_at/updated_at.
    public $timestamps = false;

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    protected $fillable = [
        'id_pasien',
        'status',
        'dibuat_otomatis_pada',
        'terakhir_login_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibuat_otomatis_pada' => 'datetime',
            'terakhir_login_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'id_pasien');
    }
}
