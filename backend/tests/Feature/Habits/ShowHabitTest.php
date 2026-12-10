<?php

namespace Tests\Feature\Habits;

use App\Models\Habit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowHabitTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_see_own_habit(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->onWeekdays([1, 3, 5])->create();

        $this->getJson("/api/habits/{$habit->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $habit->id)
            ->assertJsonPath('data.days_of_week', [1, 3, 5]);
    }

    public function test_habit_of_another_user_is_not_found(): void
    {
        $this->asUser();
        $habit = Habit::factory()->create();

        $this->getJson("/api/habits/{$habit->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_missing_habit_is_not_found(): void
    {
        $this->asUser();

        $this->getJson('/api/habits/99999')->assertNotFound();
    }
}