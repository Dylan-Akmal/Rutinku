<?php

namespace Tests\Feature\Reports;

use App\Models\CheckIn;
use App\Models\Habit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Kamis, 10 Desember 2026.
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));
        $this->user = $this->asUser();
    }

    private function checkIns(Habit $habit, array $dates): void
    {
        foreach ($dates as $date) {
            CheckIn::factory()->for($habit)->onDate($date)->create();
        }
    }

    public function test_current_month_report_combines_daily_and_weekly_habits(): void
    {
        $daily = Habit::factory()->for($this->user)->startedOn('2026-12-01')->create(['name' => 'Harian']);
        $this->checkIns($daily, [
            '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04',
            '2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09',
        ]);

        $weekly = Habit::factory()->for($this->user)->timesPerWeek(3)->startedOn('2026-12-01')->create(['name' => 'Mingguan']);
        $this->checkIns($weekly, ['2026-12-01', '2026-12-03', '2026-12-05', '2026-12-07', '2026-12-08', '2026-12-09']);

        $this->getJson('/api/reports/monthly')
            ->assertOk()
            ->assertJsonPath('month', '2026-12')
            ->assertJsonPath('habits.0.id', $daily->id)
            ->assertJsonPath('habits.0.unit', 'day')
            ->assertJsonPath('habits.0.scheduled', 9)
            ->assertJsonPath('habits.0.completed', 8)
            ->assertJsonPath('habits.0.rate', 89)
            ->assertJsonPath('habits.1.id', $weekly->id)
            ->assertJsonPath('habits.1.unit', 'week')
            ->assertJsonPath('habits.1.rate', 100)
            ->assertJsonPath('overall.habit_count', 2)
            ->assertJsonPath('overall.average_rate', 95)
            ->assertJsonPath('overall.completed_days', 14)
            ->assertJsonCount(10, 'days')
            ->assertJsonPath('days.0', ['date' => '2026-12-01', 'done' => 2, 'partial' => 0, 'missed' => 0])
            ->assertJsonPath('days.4', ['date' => '2026-12-05', 'done' => 1, 'partial' => 0, 'missed' => 1])
            ->assertJsonPath('days.9', ['date' => '2026-12-10', 'done' => 0, 'partial' => 0, 'missed' => 0]);
    }

    public function test_past_month_only_includes_habits_started_by_then(): void
    {
        $november = Habit::factory()->for($this->user)->startedOn('2026-11-25')->create();
        $this->checkIns($november, ['2026-11-28', '2026-11-29', '2026-11-30']);
        Habit::factory()->for($this->user)->startedOn('2026-12-01')->create();

        $this->getJson('/api/reports/monthly?month=2026-11')
            ->assertOk()
            ->assertJsonPath('month', '2026-11')
            ->assertJsonCount(1, 'habits')
            ->assertJsonPath('habits.0.id', $november->id)
            ->assertJsonPath('habits.0.scheduled', 6)
            ->assertJsonPath('habits.0.completed', 3)
            ->assertJsonPath('habits.0.rate', 50)
            ->assertJsonCount(30, 'days');
    }

    public function test_archived_habits_are_included_and_marked(): void
    {
        Habit::factory()->for($this->user)->archived()->startedOn('2026-12-01')->create();

        $this->getJson('/api/reports/monthly')
            ->assertOk()
            ->assertJsonPath('habits.0.is_archived', true);
    }

    public function test_habits_of_other_users_are_not_included(): void
    {
        Habit::factory()->startedOn('2026-12-01')->create();

        $this->getJson('/api/reports/monthly')
            ->assertOk()
            ->assertJsonCount(0, 'habits')
            ->assertJsonPath('overall.average_rate', null);
    }

    public function test_future_month_is_rejected(): void
    {
        $this->getJson('/api/reports/monthly?month=2027-01')
            ->assertUnprocessable()
            ->assertJsonPath('errors.month.0', 'Laporan untuk bulan yang akan datang belum tersedia.');
    }

    public function test_invalid_month_format_is_rejected(): void
    {
        $this->getJson('/api/reports/monthly?month=12-2026')
            ->assertUnprocessable()
            ->assertJsonPath('errors.month.0', 'Bulan harus berformat TTTT-BB, misalnya 2026-12.');
    }
}