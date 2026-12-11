<?php

namespace Database\Factories;

use App\Models\CheckIn;
use App\Models\Habit;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CheckIn>
 */
class CheckInFactory extends Factory
{
    protected $model = CheckIn::class;

    public function definition(): array
    {
        return [
            'habit_id' => Habit::factory(),
            'check_date' => today(),
            'count' => 1,
            'note' => null,
        ];
    }

    public function onDate(CarbonInterface|string $date): static
    {
        return $this->state(fn () => ['check_date' => $date]);
    }
}