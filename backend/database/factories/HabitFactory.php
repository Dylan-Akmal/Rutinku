<?php

namespace Database\Factories;

use App\Models\Habit;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Habit>
 */
class HabitFactory extends Factory
{
    protected $model = Habit::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'emoji' => '✅',
            'color' => fake()->randomElement(Habit::COLORS),
            'goal_type' => Habit::GOAL_CHECK,
            'target_count' => 1,
            'unit' => null,
            'frequency_type' => Habit::FREQ_DAILY,
            'days_of_week' => null,
            'times_per_week' => null,
            'reminder_time' => null,
            'start_date' => today(),
            'archived_at' => null,
        ];
    }

    public function countType(int $target = 8, string $unit = 'gelas'): static
    {
        return $this->state(fn () => [
            'goal_type' => Habit::GOAL_COUNT,
            'target_count' => $target,
            'unit' => $unit,
        ]);
    }

    public function onWeekdays(array $days): static
    {
        return $this->state(fn () => [
            'frequency_type' => Habit::FREQ_WEEKDAYS,
            'days_of_week' => $days,
            'times_per_week' => null,
        ]);
    }

    public function timesPerWeek(int $times): static
    {
        return $this->state(fn () => [
            'frequency_type' => Habit::FREQ_TIMES_PER_WEEK,
            'days_of_week' => null,
            'times_per_week' => $times,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn () => ['archived_at' => now()]);
    }

    public function startedOn(CarbonInterface|string $date): static
    {
        return $this->state(fn () => ['start_date' => $date]);
    }
}