<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_jadwal')->constrained('control_schedules')->cascadeOnDelete();
            $table->enum('jenis', ['reschedule', 'cancel']);
            // Jadwal saat diajukan, supaya riwayatnya tetap terbaca setelah jadwal berubah.
            $table->date('tanggal_lama');
            $table->time('waktu_lama');
            $table->date('tanggal_baru')->nullable();
            $table->time('waktu_baru')->nullable();
            $table->string('alasan', 500);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('catatan_admin', 500)->nullable();
            $table->foreignId('id_admin')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_change_requests');
    }
};
