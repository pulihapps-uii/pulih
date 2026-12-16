<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_admin')->constrained('admins')->restrictOnDelete();
            $table->char('nik', 16)->unique();
            $table->string('nama_lengkap');
            $table->date('tanggal_lahir');
            $table->string('email')->unique();
            $table->string('no_hp', 20);
            $table->text('alamat');
            $table->text('catatan_admin')->nullable();
            $table->timestamps();

            // Login pasien mencari berdasarkan Tanggal Lahir + Nama Lengkap (BR-03).
            $table->index(['tanggal_lahir', 'nama_lengkap']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
