<?php

namespace Tests\Feature\Habits;

use App\Models\CheckIn;
use App\Models\Habit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitHeatmapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Kamis, 10 Desember 2026. 8 Desember adalah hari ke-342, jadi indeksnya 341.
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));
    }

    public function test_heatmap_returns_every_day_of_the_year_with_status(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->startedOn('2026-12-08')->create();
        CheckIn::factory()->for($habit)->onDate('2026-12-08')->create();

        $this->getJson("/api/habits/{$habit->id}/heatmap")
            ->assertOk()
            ->assertJsonPath('habit_id', $habit->id)
            ->assertJsonPath('year', 2026)
            ->assertJsonCount(365, 'days')
            ->assertJsonPath('days.0.date', '2026-01-01')
            ->assertJsonPath('days.0.status', 'before_start')
            ->assertJsonPath('days.341.date', '2026-12-08')
            ->assertJsonPath('days.341.status', 'done')
            ->assertJsonPath('days.342.status', 'missed')
            ->assertJsonPath('days.343.status', 'pending')
            ->assertJsonPath('days.344.status', 'future')
            ->assertJsonPath('summary', ['done' => 1, 'partial' => 0, 'missed' => 1]);
    }

    public function test_past_year_before_start_is_empty(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->startedOn('2026-12-01')->create();

        $this->getJson("/api/habits/{$habit->id}/heatmap?year=2025")
            ->assertOk()
            ->assertJsonPath('year', 2025)
            ->assertJsonCount(365, 'days')
            ->assertJsonPath('days.364.status', 'before_start')
            ->assertJsonPath('summary', ['done' => 0, 'partial' => 0, 'missed' => 0]);
    }

    public function test_future_year_is_rejected(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->create();

        $this->getJson("/api/habits/{$habit->id}/heatmap?year=2027")
            ->assertUnprocessable()
            ->assertJsonPath('errors.year.0', 'Tahun harus di antara 2000 dan 2026.');
    }

    public function test_archived_habit_heatmap_is_still_available(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->archived()->create();

        $this->getJson("/api/habits/{$habit->id}/heatmap")->assertOk();
    }

    public function test_heatmap_of_another_users_habit_is_not_found(): void
    {
        $this->asUser();
        $habit = Habit::factory()->create();

        $this->getJson("/api/habits/{$habit->id}/heatmap?year=1990")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }
}