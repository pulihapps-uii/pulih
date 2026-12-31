<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ControlScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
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

    /** Hanya jadwal terjadwal yang waktunya belum lewat yang boleh diajukan ganti atau batal oleh pasien. */
    /** Tanggalnya sudah lewat, tetapi belum ditandai selesai atau dibatalkan. */
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_SCHEDULED && $this->tanggal_kontrol->lt(today());
    }

    public function canBeChangedByPatient(): bool
    {
        return $this->status === self::STATUS_SCHEDULED
            && Carbon::parse($this->tanggal_kontrol->toDateString().' '.$this->waktu_kontrol)->isFuture();
    }

    /** Pasien sudah punya jadwal terjadwal lain pada tanggal dan jam itu. */
    public static function hasClash(int $patientId, string $date, string $time, ?int $ignoreId = null): bool
    {
        return self::query()
            ->where('id_pasien', $patientId)
            ->where('status', self::STATUS_SCHEDULED)
            ->whereDate('tanggal_kontrol', $date)
            ->where('waktu_kontrol', "{$time}:00")
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    /**
     * Jadwal yang masih akan datang, termasuk hari ini, diurutkan dari yang terdekat.
     *
     * @param  Builder<ControlSchedule>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', self::STATUS_SCHEDULED)
            ->whereDate('tanggal_kontrol', '>=', today())
            ->orderBy('tanggal_kontrol')
            ->orderBy('waktu_kontrol');
    }

    /**
     * Riwayat kontrol (selesai dan dibatalkan), dari yang terbaru.
     *
     * @param  Builder<ControlSchedule>  $query
     */
    public function scopeHistory(Builder $query): void
    {
        // Termasuk yang tanggalnya sudah lewat tetapi belum ditandai selesai oleh petugas.
        $query->where(fn (Builder $history) => $history
            ->whereIn('status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED])
            ->orWhere(fn (Builder $overdue) => $overdue
                ->where('status', self::STATUS_SCHEDULED)
                ->whereDate('tanggal_kontrol', '<', today())))
            ->orderByDesc('tanggal_kontrol')
            ->orderByDesc('waktu_kontrol');
    }

    /**
     * Pencarian pada poli/layanan dan catatan. Kata kosong berarti tanpa filter.
     *
     * @param  Builder<ControlSchedule>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        // `%` dan `_` dari pengguna dicari apa adanya. Karakter escape `!` berlaku di MySQL dan SQLite.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(fn (Builder $inner) => $inner
            ->whereRaw("poli_layanan like ? escape '!'", [$like])
            ->orWhereRaw("catatan like ? escape '!'", [$like]));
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

    /** @return HasMany<ScheduleChangeRequest, $this> */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(ScheduleChangeRequest::class, 'id_jadwal');
    }

    /** @return HasMany<EmailReminder, $this> */
    public function emailReminders(): HasMany
    {
        return $this->hasMany(EmailReminder::class, 'id_jadwal');
    }
}
