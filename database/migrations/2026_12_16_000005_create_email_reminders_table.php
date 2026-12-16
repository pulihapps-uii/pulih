<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_admin')->constrained('admins')->restrictOnDelete();
            $table->foreignId('id_pasien')->constrained('patients')->restrictOnDelete();
            $table->foreignId('id_jadwal')->nullable()->constrained('control_schedules')->nullOnDelete();
            $table->string('subjek');
            $table->text('isi_pesan');
            $table->string('email_tujuan');
            $table->enum('status_kirim', ['queued', 'sent', 'failed'])->default('queued');
            $table->timestamp('dikirim_pada')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_reminders');
    }
};
