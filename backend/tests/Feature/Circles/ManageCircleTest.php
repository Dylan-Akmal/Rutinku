<?php

namespace Tests\Feature\Circles;

use App\Models\Circle;
use App\Models\Habit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageCircleTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $member;
    private Circle $circle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->member = User::factory()->create();
        $this->circle = Circle::factory()->for($this->owner, 'owner')->create(['name' => 'Teman Kos']);
        $this->circle->members()->attach($this->member->id);
    }

    public function test_owner_can_rename_circle(): void
    {
        $this->asUser($this->owner);

        $this->putJson("/api/circles/{$this->circle->id}", ['name' => 'Kos Mawar'])
            ->assertOk()
            ->assertJsonPath('message', 'Nama lingkaran berhasil diubah.')
            ->assertJsonPath('data.name', 'Kos Mawar');
    }

    public function test_member_cannot_rename_and_non_member_gets_404(): void
    {
        $this->asUser($this->member);
        $this->putJson("/api/circles/{$this->circle->id}", ['name' => 'Kos Mawar'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Hanya pemilik lingkaran yang bisa melakukan ini.');

        $this->asUser(User::factory()->create());
        $this->putJson("/api/circles/{$this->circle->id}", ['name' => 'Kos Mawar'])->assertNotFound();

        $this->assertSame('Teman Kos', $this->circle->fresh()->name);
    }

    public function test_owner_can_regenerate_invite_code_and_old_code_stops_working(): void
    {
        $oldCode = $this->circle->invite_code;
        $this->asUser($this->owner);

        $newCode = $this->postJson("/api/circles/{$this->circle->id}/invite-code")
            ->assertOk()
            ->assertJsonPath('message', 'Kode undangan baru berhasil dibuat. Kode lama tidak berlaku lagi.')
            ->json('data.invite_code');

        $this->assertNotSame($oldCode, $newCode);

        $this->asUser(User::factory()->create());
        $this->postJson('/api/circles/join', ['invite_code' => $oldCode])->assertNotFound();
        $this->postJson('/api/circles/join', ['invite_code' => $newCode])->assertOk();
    }

    public function test_member_cannot_regenerate_invite_code(): void
    {
        $this->asUser($this->member);

        $this->postJson("/api/circles/{$this->circle->id}/invite-code")->assertForbidden();
    }

    public function test_owner_can_delete_circle_and_habits_stay(): void
    {
        $habit = Habit::factory()->for($this->member)->create();
        $this->circle->habits()->attach($habit->id);
        $this->asUser($this->owner);

        $this->deleteJson("/api/circles/{$this->circle->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Lingkaran berhasil dihapus.');

        $this->assertModelMissing($this->circle);
        $this->assertDatabaseCount('circle_members', 0);
        $this->assertDatabaseCount('circle_habits', 0);
        $this->assertModelExists($habit);
    }

    public function test_member_cannot_delete_circle(): void
    {
        $this->asUser($this->member);

        $this->deleteJson("/api/circles/{$this->circle->id}")->assertForbidden();

        $this->assertModelExists($this->circle);
    }
}