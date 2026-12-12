<?php

namespace Database\Factories;

use App\Models\Circle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Circle>
 */
class CircleFactory extends Factory
{
    protected $model = Circle::class;

    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'name' => 'Lingkaran '.fake()->unique()->numberBetween(1, 99999),
            'invite_code' => Circle::generateInviteCode(),
        ];
    }

    /**
     * Pemilik otomatis tercatat sebagai anggota, sama seperti lewat endpoint.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (Circle $circle) => $circle->members()->attach($circle->owner_id));
    }
}