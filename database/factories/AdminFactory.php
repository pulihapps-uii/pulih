<?php

namespace Database\Factories;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Admin>
 */
class AdminFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'google_id' => fake()->unique()->numerify('1####################'),
            'nama' => fake('id_ID')->name(),
            'email' => fake()->unique()->userName().'@puskesmaspulih.go.id',
            'avatar' => null,
        ];
    }
}
