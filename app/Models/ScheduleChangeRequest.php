<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Permintaan pasien untuk mengganti atau membatalkan jadwal. Jadwal baru berubah setelah disetujui admin. */
class ScheduleChangeRequest extends Model
{
    public const TYPE_RESCHEDULE = 'reschedule';

    public const TYPE_CANCEL = 'cancel';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected $fillable = [
        'id_jadwal',
        'jenis',
        'tanggal_lama',
        'waktu_lama',
        'tanggal_baru',
        'waktu_baru',
        'alasan',
        'status',
        'catatan_admin',
        'id_admin',
        'diputuskan_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lama' => 'date:Y-m-d',
            'tanggal_baru' => 'date:Y-m-d',
            'diputuskan_pada' => 'datetime',
        ];
    }

    /** @return Attribute<string|null, mixed> */
    protected function waktuLama(): Attribute
    {
        return $this->jam();
    }

    /** @return Attribute<string|null, mixed> */
    protected function waktuBaru(): Attribute
    {
        return $this->jam();
    }

    /**
     * Sama dengan ControlSchedule: dibaca "H:i", disimpan "H:i:s".
     *
     * @return Attribute<string|null, mixed>
     */
    private function jam(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : Carbon::parse($value)->format('H:i'),
            set: fn (mixed $value) => $value === null ? null : Carbon::parse($value)->format('H:i:s'),
        );
    }

    /** @param  Builder<ScheduleChangeRequest>  $query */
    public function scopePending(Builder $query): void
    {
        $query->where('status', self::STATUS_PENDING);
    }

    /** @return BelongsTo<ControlSchedule, $this> */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ControlSchedule::class, 'id_jadwal');
    }
}
