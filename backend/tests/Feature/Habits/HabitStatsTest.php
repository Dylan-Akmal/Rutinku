<?php

namespace Tests\Feature\Habits;

use App\Models\CheckIn;
use App\Models\Habit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Kamis, 10 Desember 2026.
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));
    }

    public function test_habit_detail_includes_stats_from_database(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->countType(8)->startedOn('2026-12-06')->create();

        foreach (['2026-12-06' => 8, '2026-12-07' => 8, '2026-12-08' => 3, '2026-12-09' => 8, '2026-12-10' => 8] as $date => $count) {
            CheckIn::factory()->for($habit)->onDate($date)->create(['count' => $count]);
        }

        $this->getJson("/api/habits/{$habit->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $habit->id)
            ->assertJsonPath('stats.streak_unit', 'day')
            ->assertJsonPath('stats.current_streak', 2)
            ->assertJsonPath('stats.longest_streak', 2)
            ->assertJsonPath('stats.completion_rate', 80)
            ->assertJsonPath('stats.total_completions', 4)
            ->assertJsonPath('stats.today.count', 8)
            ->assertJsonPath('stats.today.is_completed', true);
    }

    public function test_stats_only_use_check_ins_of_that_habit(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->startedOn('2026-12-08')->create();
        $other = Habit::factory()->for($user)->startedOn('2026-12-08')->create();

        CheckIn::factory()->for($other)->onDate('2026-12-08')->create();
        CheckIn::factory()->for($other)->onDate('2026-12-09')->create();

        $this->getJson("/api/habits/{$habit->id}")
            ->assertOk()
            ->assertJsonPath('stats.current_streak', 0)
            ->assertJsonPath('stats.total_completions', 0)
            ->assertJsonPath('stats.completion_rate', 0);
    }
}