<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EmailReminderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailReminder extends Model
{
    /** @use HasFactory<EmailReminderFactory> */
    use HasFactory;

    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    // Tabel log ini hanya memiliki created_at.
    public const UPDATED_AT = null;

    protected $attributes = [
        'status_kirim' => self::STATUS_QUEUED,
    ];

    protected $fillable = [
        'id_admin',
        'id_pasien',
        'id_jadwal',
        'subjek',
        'isi_pesan',
        'email_tujuan',
        'status_kirim',
        'dikirim_pada',
    ];

    protected function casts(): array
    {
        return [
            'dikirim_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Admin, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin');
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'id_pasien');
    }

    /** @return BelongsTo<ControlSchedule, $this> */
    public function controlSchedule(): BelongsTo
    {
        return $this->belongsTo(ControlSchedule::class, 'id_jadwal');
    }
}
