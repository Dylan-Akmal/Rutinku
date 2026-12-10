<?php

namespace Tests\Feature\Habits;

use App\Models\Habit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateHabitTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Minum air',
            'emoji' => '💧',
            'color' => '#0ea5e9',
            'goal_type' => 'count',
            'target_count' => 8,
            'unit' => 'gelas',
            'frequency_type' => 'daily',
            'reminder_time' => '07:00',
        ], $overrides);
    }

    public function test_guest_cannot_create_habit(): void
    {
        $this->postJson('/api/habits', $this->payload())->assertUnauthorized();
    }

    public function test_user_can_create_count_habit(): void
    {
        $user = $this->asUser();

        $this->postJson('/api/habits', $this->payload())
            ->assertCreated()
            ->assertJsonPath('message', 'Kebiasaan berhasil ditambahkan.')
            ->assertJsonPath('data.name', 'Minum air')
            ->assertJsonPath('data.color', '#0EA5E9')
            ->assertJsonPath('data.goal_type', 'count')
            ->assertJsonPath('data.target_count', 8)
            ->assertJsonPath('data.unit', 'gelas')
            ->assertJsonPath('data.reminder_time', '07:00')
            ->assertJsonPath('data.start_date', today()->toDateString())
            ->assertJsonPath('data.is_archived', false);

        $this->assertDatabaseHas('habits', [
            'user_id' => $user->id,
            'name' => 'Minum air',
            'color' => '#0EA5E9',
        ]);
    }

    public function test_check_habit_ignores_target_and_unit(): void
    {
        $this->asUser();

        $this->postJson('/api/habits', $this->payload([
            'name' => 'Lari pagi',
            'goal_type' => 'check',
            'target_count' => 50,
            'unit' => 'km',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.target_count', 1)
            ->assertJsonPath('data.unit', null);
    }

    public function test_weekdays_are_stored_sorted(): void
    {
        $this->asUser();

        $this->postJson('/api/habits', $this->payload([
            'goal_type' => 'check',
            'frequency_type' => 'weekdays',
            'days_of_week' => [5, 1, 3],
            'times_per_week' => 4,
        ]))
            ->assertCreated()
            ->assertJsonPath('data.days_of_week', [1, 3, 5])
            ->assertJsonPath('data.times_per_week', null);
    }

    public function test_times_per_week_drops_days_of_week(): void
    {
        $this->asUser();

        $this->postJson('/api/habits', $this->payload([
            'frequency_type' => 'times_per_week',
            'times_per_week' => 3,
            'days_of_week' => [1, 2],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.times_per_week', 3)
            ->assertJsonPath('data.days_of_week', null);
    }

    public function test_name_must_be_unique_per_user_ignoring_case(): void
    {
        $user = $this->asUser();
        Habit::factory()->for($user)->create(['name' => 'Minum air']);

        $this->postJson('/api/habits', $this->payload(['name' => 'MINUM AIR']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Kamu sudah punya kebiasaan dengan nama ini.');
    }

    public function test_same_name_is_allowed_for_different_users(): void
    {
        Habit::factory()->create(['name' => 'Minum air']);
        $this->asUser();

        $this->postJson('/api/habits', $this->payload())->assertCreated();
    }

    public function test_count_habit_requires_target_and_unit_and_at_most_six_days(): void
    {
        $this->asUser();
        $payload = $this->payload([
            'frequency_type' => 'weekdays',
            'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
        ]);
        unset($payload['target_count'], $payload['unit']);

        $this->postJson('/api/habits', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.target_count.0', 'Target wajib diisi.')
            ->assertJsonPath('errors.unit.0', 'Satuan wajib diisi.')
            ->assertJsonPath('errors.days_of_week.0', 'Pilih paling banyak 6 hari. Untuk setiap hari, gunakan frekuensi setiap hari.');
    }

    public function test_color_reminder_time_and_times_per_week_are_validated(): void
    {
        $this->asUser();

        $this->postJson('/api/habits', $this->payload([
            'color' => '#123456',
            'reminder_time' => '7 pagi',
            'frequency_type' => 'times_per_week',
            'times_per_week' => 7,
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.color.0', 'Warna yang dipilih tidak valid.')
            ->assertJsonPath('errors.reminder_time.0', 'Jam pengingat harus berformat JJ:MM, misalnya 07:30.')
            ->assertJsonPath('errors.times_per_week.0', 'Jumlah per minggu harus bernilai 1 sampai 6.');
    }

    public function test_days_of_week_must_be_distinct(): void
    {
        $this->asUser();

        $this->postJson('/api/habits', $this->payload([
            'frequency_type' => 'weekdays',
            'days_of_week' => [1, 1],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'days_of_week.0' => 'Hari memiliki nilai yang sama lebih dari sekali.',
            ]);
    }

    public function test_cannot_exceed_twenty_active_habits(): void
    {
        $user = $this->asUser();
        Habit::factory()->count(20)->for($user)->create();

        $this->postJson('/api/habits', $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('message', 'Batas 20 kebiasaan aktif sudah tercapai. Arsipkan kebiasaan lain terlebih dahulu.');

        $this->assertSame(20, Habit::ownedBy($user)->count());
    }

    public function test_archived_habits_do_not_count_toward_the_limit(): void
    {
        $user = $this->asUser();
        Habit::factory()->count(19)->for($user)->create();
        Habit::factory()->count(3)->for($user)->archived()->create();

        $this->postJson('/api/habits', $this->payload())->assertCreated();
    }
}