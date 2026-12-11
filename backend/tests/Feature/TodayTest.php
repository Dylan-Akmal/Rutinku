<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Habit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Hari ini dibekukan di Kamis, 10 Desember 2026 (dayOfWeekIso = 4).
 */
class TodayTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));
        $this->user = $this->asUser();
    }

    private function habit(): \Database\Factories\HabitFactory
    {
        return Habit::factory()->for($this->user)->startedOn('2026-12-01');
    }

    public function test_guest_cannot_see_today(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/today')->assertUnauthorized();
    }

    public function test_empty_when_user_has_no_habits(): void
    {
        $this->getJson('/api/today')
            ->assertOk()
            ->assertJsonPath('date', '2026-12-10')
            ->assertJsonPath('summary.total', 0)
            ->assertJsonPath('summary.done', 0)
            ->assertJsonCount(0, 'data');
    }

    public function test_only_scheduled_active_own_habits_are_listed(): void
    {
        $daily = $this->habit()->create(['name' => 'Harian']);
        $thursday = $this->habit()->onWeekdays([2, 4])->create(['name' => 'Selasa Kamis']);
        $weekly = $this->habit()->timesPerWeek(3)->create(['name' => 'Tiga kali seminggu']);

        $this->habit()->onWeekdays([1, 3, 5])->create(['name' => 'Senin Rabu Jumat']);
        $this->habit()->archived()->create(['name' => 'Diarsipkan']);
        Habit::factory()->for($this->user)->startedOn('2026-12-11')->create(['name' => 'Mulai besok']);
        Habit::factory()->startedOn('2026-12-01')->create(['name' => 'Milik orang lain']);

        $this->getJson('/api/today')
            ->assertOk()
            ->assertJsonPath('summary.total', 3)
            ->assertJsonPath('data.0.id', $daily->id)
            ->assertJsonPath('data.1.id', $thursday->id)
            ->assertJsonPath('data.2.id', $weekly->id);
    }

    public function test_progress_shows_partial_count_habit(): void
    {
        $habit = $this->habit()->countType(8, 'gelas')->create();
        CheckIn::factory()->for($habit)->onDate('2026-12-10')->create(['count' => 3]);

        $this->getJson('/api/today')
            ->assertOk()
            ->assertJsonPath('data.0.unit', 'gelas')
            ->assertJsonPath('data.0.progress.count', 3)
            ->assertJsonPath('data.0.progress.is_completed', false)
            ->assertJsonPath('data.0.progress.is_done', false)
            ->assertJsonPath('summary.done', 0);
    }

    public function test_progress_shows_current_streak_with_pending_today(): void
    {
        $habit = $this->habit()->create();
        CheckIn::factory()->for($habit)->onDate('2026-12-08')->create();
        CheckIn::factory()->for($habit)->onDate('2026-12-09')->create();

        $this->getJson('/api/today')
            ->assertOk()
            ->assertJsonPath('data.0.progress.current_streak', 2)
            ->assertJsonPath('data.0.progress.streak_unit', 'day')
            ->assertJsonPath('data.0.progress.is_completed', false);
    }

    public function test_weekly_habit_is_done_once_week_target_is_reached(): void
    {
        $daily = $this->habit()->create(['name' => 'Harian']);
        CheckIn::factory()->for($daily)->onDate('2026-12-10')->create();

        // Senin, Selasa, Rabu sudah dikerjakan: target 3 per minggu tercapai sebelum hari ini.
        $weekly = $this->habit()->timesPerWeek(3)->create(['name' => 'Tiga kali seminggu']);
        foreach (['2026-12-07', '2026-12-08', '2026-12-09'] as $date) {
            CheckIn::factory()->for($weekly)->onDate($date)->create();
        }

        $this->getJson('/api/today')
            ->assertOk()
            ->assertJsonPath('summary.total', 2)
            ->assertJsonPath('summary.done', 2)
            ->assertJsonPath('data.1.progress.is_completed', false)
            ->assertJsonPath('data.1.progress.is_done', true)
            ->assertJsonPath('data.1.progress.streak_unit', 'week')
            ->assertJsonPath('data.1.progress.this_week', ['done' => 3, 'target' => 3]);
    }
}