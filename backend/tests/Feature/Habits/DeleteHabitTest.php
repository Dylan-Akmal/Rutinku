<?php

namespace Tests\Feature\Habits;

use App\Models\Circle;
use App\Models\Habit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteHabitTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_habit_removes_its_check_ins_and_circle_links(): void
    {
        $user = $this->asUser();
        $habit = Habit::factory()->for($user)->create();
        $habit->checkIns()->create(['check_date' => today(), 'count' => 1]);

        $circle = $user->ownedCircles()->create([
            'name' => 'Teman Kos',
            'invite_code' => Circle::generateInviteCode(),
        ]);
        $circle->members()->attach($user->id);
        $circle->habits()->attach($habit->id);

        $this->deleteJson("/api/habits/{$habit->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Kebiasaan dan seluruh riwayatnya berhasil dihapus.');

        $this->assertModelMissing($habit);
        $this->assertDatabaseCount('check_ins', 0);
        $this->assertDatabaseCount('circle_habits', 0);
        $this->assertModelExists($circle);
    }

    public function test_cannot_delete_habit_of_another_user(): void
    {
        $this->asUser();
        $habit = Habit::factory()->create();

        $this->deleteJson("/api/habits/{$habit->id}")->assertNotFound();

        $this->assertModelExists($habit);
    }
}