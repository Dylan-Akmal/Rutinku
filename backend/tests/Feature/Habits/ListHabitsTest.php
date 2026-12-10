<?php

namespace Tests\Feature\Habits;

use App\Models\Habit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListHabitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_habits(): void
    {
        $this->getJson('/api/habits')->assertUnauthorized();
    }

    public function test_lists_only_own_active_habits_in_creation_order(): void
    {
        $user = $this->asUser();
        $first = Habit::factory()->for($user)->create(['name' => 'Pertama']);
        $second = Habit::factory()->for($user)->create(['name' => 'Kedua']);
        Habit::factory()->for($user)->archived()->create();
        Habit::factory()->create(); // milik user lain

        $this->getJson('/api/habits')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonPath('meta.status', 'active')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.active_limit', 20);
    }

    public function test_lists_archived_habits_newest_first(): void
    {
        $user = $this->asUser();
        Habit::factory()->for($user)->create();
        $older = Habit::factory()->for($user)->create(['archived_at' => now()->subDays(2)]);
        $newer = Habit::factory()->for($user)->create(['archived_at' => now()->subDay()]);

        $this->getJson('/api/habits?status=archived')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.0.is_archived', true)
            ->assertJsonPath('meta.status', 'archived');
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->asUser();

        $this->getJson('/api/habits?status=semua')
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Status yang dipilih tidak valid.');
    }
}