<?php

namespace Tests\Feature\Habits;

use App\Models\Habit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveRestoreHabitTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_archive_habit(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->create();

        $this->postJson("/api/habits/{$habit->id}/archive")
            ->assertOk()
            ->assertJsonPath('message', 'Kebiasaan berhasil diarsipkan.')
            ->assertJsonPath('data.is_archived', true);

        $this->assertNotNull($habit->fresh()->archived_at);
    }

    public function test_archiving_twice_is_rejected(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->archived()->create();

        $this->postJson("/api/habits/{$habit->id}/archive")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kebiasaan ini sudah diarsipkan.');
    }

    public function test_user_can_restore_archived_habit(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->archived()->create();

        $this->postJson("/api/habits/{$habit->id}/restore")
            ->assertOk()
            ->assertJsonPath('message', 'Kebiasaan berhasil dipulihkan.')
            ->assertJsonPath('data.is_archived', false);

        $this->assertNull($habit->fresh()->archived_at);
    }

    public function test_restoring_active_habit_is_rejected(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->create();

        $this->postJson("/api/habits/{$habit->id}/restore")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kebiasaan ini tidak sedang diarsipkan.');
    }

    public function test_restore_is_blocked_when_active_limit_is_reached(): void
    {
        $user = $this->asUser();
        Habit::factory()->count(20)->for($user)->create();
        $habit = Habit::factory()->for($user)->archived()->create();

        $this->postJson("/api/habits/{$habit->id}/restore")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Batas 20 kebiasaan aktif sudah tercapai. Arsipkan kebiasaan lain terlebih dahulu.');

        $this->assertNotNull($habit->fresh()->archived_at);
    }

    public function test_cannot_archive_or_restore_habit_of_another_user(): void
    {
        $this->asUser();
        $active = Habit::factory()->create();
        $archived = Habit::factory()->archived()->create();

        $this->postJson("/api/habits/{$active->id}/archive")->assertNotFound();
        $this->postJson("/api/habits/{$archived->id}/restore")->assertNotFound();

        $this->assertNull($active->fresh()->archived_at);
        $this->assertNotNull($archived->fresh()->archived_at);
    }
}