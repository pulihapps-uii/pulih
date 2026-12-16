<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Patient;
use App\Models\PatientAccount;
use Illuminate\Database\Seeder;

class PatientSeeder extends Seeder
{
    /**
     * Seluruh identitas fiktif. Email memakai example.com agar uji SMTP tidak terkirim ke orang lain,
     * dan NIK memakai kode wilayah 340499 yang tidak terdaftar (tanggal lahir perempuan + 40).
     */
    public function run(): void
    {
        $admins = Admin::query()->orderBy('id')->get();

        $patients = [
            ['3404995203580001', 'Siti Aminah', '1958-03-12', 'siti.aminah@example.com', '081200000001', 'Jl. Kaliurang KM 9 No. 12, Ngaglik, Sleman', 'Pasien PTM hipertensi. Biasanya didampingi anak.'],
            ['3404990507550002', 'Bambang Sutrisno', '1955-07-05', 'bambang.sutrisno@example.com', '081200000002', 'Jl. Magelang KM 6 No. 45, Mlati, Sleman', 'Pasien PTM diabetes melitus tipe 2. Pendengaran berkurang, mohon bicara perlahan.'],
            ['3404996111620003', 'Sri Wahyuni', '1962-11-21', 'sri.wahyuni@example.com', '081200000003', 'Jl. Godean KM 5 No. 8, Gamping, Sleman', 'Pasien PTM hipertensi dan kolesterol tinggi.'],
            ['3404991708600004', 'Slamet Riyadi', '1960-08-17', 'slamet.riyadi@example.com', '081200000004', 'Jl. Palagan Tentara Pelajar No. 30, Ngaglik, Sleman', 'Pasien PTM penyakit jantung koroner. Menggunakan kursi roda.'],
            ['3404996802670005', 'Endang Lestari', '1967-02-28', 'endang.lestari@example.com', '081200000005', 'Jl. Wates KM 4 No. 17, Gamping, Sleman', 'Pasien PTM asma.'],
            ['3404990309700006', 'Joko Widianto', '1970-09-03', 'joko.widianto@example.com', '081200000006', 'Jl. Solo KM 10 No. 21, Kalasan, Sleman', null],
            ['3404995504740007', 'Nur Hidayati', '1974-04-15', 'nur.hidayati@example.com', '081200000007', 'Jl. Parangtritis KM 7 No. 5, Sewon, Bantul', 'Pasien PTM diabetes melitus tipe 2.'],
            ['3404992812520008', 'Suparman', '1952-12-28', 'suparman@example.com', '081200000008', 'Jl. Imogiri Timur KM 8 No. 3, Banguntapan, Bantul', 'Akun dinonaktifkan karena pasien pindah domisili.'],
        ];

        foreach ($patients as $index => [$nik, $nama, $tanggalLahir, $email, $noHp, $alamat, $catatan]) {
            $terdaftarPada = now()->subMonths(8)->addDays($index);
            $aktif = $nama !== 'Suparman';

            $patient = Patient::factory()->for($admins[$index % $admins->count()])->create([
                'nik' => $nik,
                'nama_lengkap' => $nama,
                'tanggal_lahir' => $tanggalLahir,
                'email' => $email,
                'no_hp' => $noHp,
                'alamat' => $alamat,
                'catatan_admin' => $catatan,
                'created_at' => $terdaftarPada,
                'updated_at' => $terdaftarPada,
            ]);

            PatientAccount::factory()->for($patient)->create([
                'status' => $aktif ? PatientAccount::STATUS_ACTIVE : PatientAccount::STATUS_INACTIVE,
                'dibuat_otomatis_pada' => $terdaftarPada,
            ]);
        }
    }
}
