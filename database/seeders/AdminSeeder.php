<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::factory()->createMany([
            [
                'google_id' => '100000000000000000001',
                'nama' => 'Ratna Wulandari',
                'email' => 'ratna.wulandari@puskesmaspulih.go.id',
            ],
            [
                'google_id' => '100000000000000000002',
                'nama' => 'Agus Prasetyo',
                'email' => 'agus.prasetyo@puskesmaspulih.go.id',
            ],
        ]);
    }
}
