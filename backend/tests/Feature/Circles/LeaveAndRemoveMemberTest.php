<?php

namespace Tests\Feature\Circles;

use App\Models\Circle;
use App\Models\Habit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveAndRemoveMemberTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $member;
    private Circle $circle;
    private Habit $ownerHabit;
    private Habit $memberHabit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->member = User::factory()->create();
        $this->circle = Circle::factory()->for($this->owner, 'owner')->create();
        $this->circle->members()->attach($this->member->id);

        $this->ownerHabit = Habit::factory()->for($this->owner)->create();
        $this->memberHabit = Habit::factory()->for($this->member)->create();
        $this->circle->habits()->attach([$this->ownerHabit->id, $this->memberHabit->id]);
    }

    public function test_member_can_leave_and_their_shared_habits_are_removed(): void
    {
        $this->asUser($this->member);

        $this->postJson("/api/circles/{$this->circle->id}/leave")
            ->assertOk()
            ->assertJsonPath('message', 'Kamu telah keluar dari lingkaran.');

        $this->assertFalse($this->circle->hasMember($this->member));
        $this->assertSame([$this->ownerHabit->id], $this->circle->habits()->pluck('habits.id')->all());
        $this->assertModelExists($this->memberHabit);
    }

    public function test_owner_cannot_leave(): void
    {
        $this->asUser($this->owner);

        $this->postJson("/api/circles/{$this->circle->id}/leave")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pemilik tidak bisa keluar. Hapus lingkaran jika sudah tidak dipakai.');
    }

    public function test_owner_can_remove_member_and_their_shared_habits(): void
    {
        $this->asUser($this->owner);

        $this->deleteJson("/api/circles/{$this->circle->id}/members/{$this->member->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Anggota berhasil dikeluarkan.');

        $this->assertFalse($this->circle->hasMember($this->member));
        $this->assertSame([$this->ownerHabit->id], $this->circle->habits()->pluck('habits.id')->all());
    }

    public function test_owner_cannot_remove_themselves(): void
    {
        $this->asUser($this->owner);

        $this->deleteJson("/api/circles/{$this->circle->id}/members/{$this->owner->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pemilik tidak bisa mengeluarkan dirinya sendiri.');
    }

    public function test_removing_a_non_member_is_not_found(): void
    {
        $outsider = User::factory()->create();
        $this->asUser($this->owner);

        $this->deleteJson("/api/circles/{$this->circle->id}/members/{$outsider->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Anggota tidak ditemukan.');
    }

    public function test_member_cannot_remove_other_members(): void
    {
        $this->asUser($this->member);

        $this->deleteJson("/api/circles/{$this->circle->id}/members/{$this->owner->id}")
            ->assertForbidden();
    }
}