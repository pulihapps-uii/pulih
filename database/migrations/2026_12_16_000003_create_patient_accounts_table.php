<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pasien')->unique()->constrained('patients')->cascadeOnDelete();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('dibuat_otomatis_pada')->useCurrent();
            $table->timestamp('terakhir_login_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_accounts');
    }
};
