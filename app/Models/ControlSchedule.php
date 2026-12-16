<?php

namespace App\Models;

use Database\Factories\ControlScheduleFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ControlSchedule extends Model
{
    /** @use HasFactory<ControlScheduleFactory> */
    use HasFactory;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $attributes = [
        'status' => self::STATUS_SCHEDULED,
    ];

    protected $fillable = [
        'id_pasien',
        'id_admin',
        'tanggal_kontrol',
        'waktu_kontrol',
        'poli_layanan',
        'catatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kontrol' => 'date:Y-m-d',
        ];
    }

    /**
     * Jam kontrol dibaca sebagai "H:i" dan disimpan sebagai "H:i:s".
     *
     * Cast `datetime` tidak dipakai karena akan menempelkan tanggal hari ini pada kolom TIME.
     *
     * @return Attribute<string|null, mixed>
     */
    protected function waktuKontrol(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : Carbon::parse($value)->format('H:i'),
            set: fn (mixed $value) => $value === null ? null : Carbon::parse($value)->format('H:i:s'),
        );
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'id_pasien');
    }

    /** @return BelongsTo<Admin, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin');
    }

    /** @return HasMany<EmailReminder, $this> */
    public function emailReminders(): HasMany
    {
        return $this->hasMany(EmailReminder::class, 'id_jadwal');
    }
}
