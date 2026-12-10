<?php

namespace Tests\Feature\Habits;

use App\Models\Habit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateHabitTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Minum air',
            'emoji' => '💧',
            'color' => '#0EA5E9',
            'goal_type' => 'count',
            'target_count' => 8,
            'unit' => 'gelas',
            'frequency_type' => 'daily',
            'reminder_time' => '07:00',
        ], $overrides);
    }

    public function test_user_can_update_own_habit(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->countType()->create(['name' => 'Minum air']);

        $this->putJson("/api/habits/{$habit->id}", $this->payload([
            'target_count' => 10,
            'reminder_time' => '07:30',
        ]))
            ->assertOk()
            ->assertJsonPath('message', 'Kebiasaan berhasil diperbarui.')
            ->assertJsonPath('data.target_count', 10)
            ->assertJsonPath('data.reminder_time', '07:30');

        $this->assertSame(10, $habit->fresh()->target_count);
    }

    public function test_switching_to_check_clears_target_and_unit(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->countType()->create(['name' => 'Minum air']);

        $this->putJson("/api/habits/{$habit->id}", $this->payload(['goal_type' => 'check']))
            ->assertOk()
            ->assertJsonPath('data.target_count', 1)
            ->assertJsonPath('data.unit', null);
    }

    public function test_switching_to_daily_clears_days_of_week(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->onWeekdays([1, 3, 5])->create(['name' => 'Minum air']);

        $this->putJson("/api/habits/{$habit->id}", $this->payload())
            ->assertOk()
            ->assertJsonPath('data.frequency_type', 'daily')
            ->assertJsonPath('data.days_of_week', null);
    }

    public function test_start_date_cannot_be_changed(): void
    {
        $user = $this->asUser();
        $start = today()->subDays(10)->toDateString();
        $habit = Habit::factory()->for($user)->startedOn($start)->create(['name' => 'Minum air']);

        $this->putJson("/api/habits/{$habit->id}", $this->payload(['start_date' => today()->toDateString()]))
            ->assertOk()
            ->assertJsonPath('data.start_date', $start);
    }

    public function test_name_used_by_another_own_habit_is_rejected(): void
    {
        $user = $this->asUser();
        Habit::factory()->for($user)->create(['name' => 'Minum air']);
        $habit = Habit::factory()->for($user)->create(['name' => 'Lari pagi']);

        $this->putJson("/api/habits/{$habit->id}", $this->payload(['name' => 'minum air']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Kamu sudah punya kebiasaan dengan nama ini.');
    }

    public function test_habit_of_another_user_returns_404_before_validation(): void
    {
        $user = $this->asUser();
        Habit::factory()->for($user)->create(['name' => 'Minum air']);
        $other = Habit::factory()->create(['name' => 'Punya orang']);

        // Nama "Minum air" bentrok dengan milik user sendiri, tapi yang harus menang adalah 404.
        $this->putJson("/api/habits/{$other->id}", $this->payload())
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');

        $this->assertSame('Punya orang', $other->fresh()->name);
    }

    public function test_deleted_habit_returns_404_before_validation(): void
    {
        $user = $this->asUser();
        Habit::factory()->for($user)->create(['name' => 'Minum air']);
        $deleted = Habit::factory()->for($user)->create(['name' => 'Coba hapus']);
        $id = $deleted->id;
        $deleted->delete();

        $this->putJson("/api/habits/{$id}", $this->payload())
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }
}