<?php

namespace Tests\Feature\Circles;

use App\Models\Circle;
use App\Models\Habit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShareHabitTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Circle $circle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->asUser();
        $this->circle = Circle::factory()->create();
        $this->circle->members()->attach($this->user->id);
    }

    public function test_member_can_share_own_active_habit(): void
    {
        $habit = Habit::factory()->for($this->user)->create();

        $this->postJson("/api/circles/{$this->circle->id}/habits", ['habit_id' => $habit->id])
            ->assertCreated()
            ->assertJsonPath('message', 'Kebiasaan berhasil dibagikan.');

        $this->assertDatabaseHas('circle_habits', ['circle_id' => $this->circle->id, 'habit_id' => $habit->id]);
    }

    public function test_cannot_share_habit_of_another_user_or_archived_habit(): void
    {
        $others = Habit::factory()->create();
        $archived = Habit::factory()->for($this->user)->archived()->create();

        foreach ([$others, $archived] as $habit) {
            $this->postJson("/api/circles/{$this->circle->id}/habits", ['habit_id' => $habit->id])
                ->assertUnprocessable()
                ->assertJsonPath('errors.habit_id.0', 'Kebiasaan yang dipilih tidak valid.');
        }

        $this->assertDatabaseCount('circle_habits', 0);
    }

    public function test_cannot_share_the_same_habit_twice(): void
    {
        $habit = Habit::factory()->for($this->user)->create();
        $this->circle->habits()->attach($habit->id);

        $this->postJson("/api/circles/{$this->circle->id}/habits", ['habit_id' => $habit->id])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kebiasaan ini sudah dibagikan ke lingkaran ini.');
    }

    public function test_non_member_cannot_share_to_circle(): void
    {
        $other = Circle::factory()->create();
        $habit = Habit::factory()->for($this->user)->create();

        $this->postJson("/api/circles/{$other->id}/habits", ['habit_id' => $habit->id])->assertNotFound();
    }

    public function test_member_can_stop_sharing_own_habit(): void
    {
        $habit = Habit::factory()->for($this->user)->create();
        $this->circle->habits()->attach($habit->id);

        $this->deleteJson("/api/circles/{$this->circle->id}/habits/{$habit->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Kebiasaan berhasil berhenti dibagikan.');

        $this->assertDatabaseCount('circle_habits', 0);
    }

    public function test_cannot_stop_sharing_habit_that_is_not_shared_or_not_owned(): void
    {
        $notShared = Habit::factory()->for($this->user)->create();
        $owner = User::factory()->create();
        $this->circle->members()->attach($owner->id);
        $othersShared = Habit::factory()->for($owner)->create();
        $this->circle->habits()->attach($othersShared->id);

        foreach ([$notShared, $othersShared] as $habit) {
            $this->deleteJson("/api/circles/{$this->circle->id}/habits/{$habit->id}")
                ->assertNotFound()
                ->assertJsonPath('message', 'Kebiasaan ini tidak dibagikan ke lingkaran ini.');
        }

        $this->assertDatabaseCount('circle_habits', 1);
    }
}