<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('control_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pasien')->constrained('patients')->restrictOnDelete();
            $table->foreignId('id_admin')->constrained('admins')->restrictOnDelete();
            $table->date('tanggal_kontrol');
            $table->time('waktu_kontrol');
            $table->string('poli_layanan', 100);
            $table->text('catatan')->nullable();
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->timestamps();

            // Portal pasien memfilter per pasien + status, lalu mengurutkan per tanggal.
            $table->index(['id_pasien', 'status', 'tanggal_kontrol']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('control_schedules');
    }
};
