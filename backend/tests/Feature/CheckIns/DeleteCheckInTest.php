<?php

namespace Tests\Feature\CheckIns;

use App\Models\CheckIn;
use App\Models\Habit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteCheckInTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Habit $habit;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));

        $this->user = $this->asUser();
        $this->habit = Habit::factory()->for($this->user)->startedOn('2026-12-01')->create();
    }

    private function url(Habit $habit, string $date): string
    {
        return "/api/habits/{$habit->id}/check-ins/{$date}";
    }

    public function test_user_can_cancel_check_in(): void
    {
        CheckIn::factory()->for($this->habit)->onDate('2026-12-10')->create();

        $this->deleteJson($this->url($this->habit, '2026-12-10'))
            ->assertOk()
            ->assertJsonPath('message', 'Check-in berhasil dibatalkan.');

        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_cancel_only_removes_that_date(): void
    {
        CheckIn::factory()->for($this->habit)->onDate('2026-12-09')->create();
        CheckIn::factory()->for($this->habit)->onDate('2026-12-10')->create();

        $this->deleteJson($this->url($this->habit, '2026-12-10'))->assertOk();

        $this->assertSame(
            ['2026-12-09'],
            $this->habit->checkIns()->get()->map(fn ($c) => $c->check_date->toDateString())->all()
        );
    }

    public function test_cancel_without_check_in_returns_404(): void
    {
        $this->deleteJson($this->url($this->habit, '2026-12-10'))
            ->assertNotFound()
            ->assertJsonPath('message', 'Belum ada check-in pada tanggal ini.');
    }

    public function test_cannot_cancel_outside_backfill_window(): void
    {
        CheckIn::factory()->for($this->habit)->onDate('2026-12-05')->create();

        $this->deleteJson($this->url($this->habit, '2026-12-05'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Check-in hanya bisa dicatat untuk hari ini dan 2 hari sebelumnya.');

        $this->assertDatabaseCount('check_ins', 1);
    }

    public function test_cannot_cancel_on_another_users_habit(): void
    {
        $other = Habit::factory()->startedOn('2026-12-01')->create();
        CheckIn::factory()->for($other)->onDate('2026-12-10')->create();

        $this->deleteJson($this->url($other, '2026-12-10'))
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');

        $this->assertDatabaseCount('check_ins', 1);
    }

    public function test_cannot_cancel_on_archived_habit(): void
    {
        CheckIn::factory()->for($this->habit)->onDate('2026-12-10')->create();
        $this->habit->update(['archived_at' => now()]);

        $this->deleteJson($this->url($this->habit, '2026-12-10'))->assertStatus(409);

        $this->assertDatabaseCount('check_ins', 1);
    }
}