<?php

namespace Tests\Feature\Circles;

use App\Models\Circle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JoinCircleTest extends TestCase
{
    use RefreshDatabase;

    private Circle $circle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->circle = Circle::factory()->create(['name' => 'Teman Kos']);
    }

    public function test_user_can_join_with_code_in_any_case_and_spacing(): void
    {
        $user = $this->asUser();

        $this->postJson('/api/circles/join', ['invite_code' => '  '.strtolower($this->circle->invite_code).' '])
            ->assertOk()
            ->assertJsonPath('message', 'Berhasil bergabung ke lingkaran Teman Kos.')
            ->assertJsonPath('data.id', $this->circle->id)
            ->assertJsonPath('data.is_owner', false)
            ->assertJsonPath('data.member_count', 2);

        $this->assertTrue($this->circle->hasMember($user));
    }

    public function test_unknown_code_is_not_found(): void
    {
        $this->asUser();

        $this->postJson('/api/circles/join', ['invite_code' => 'ZZZZZZZZ'])
            ->assertNotFound()
            ->assertJsonPath('message', 'Kode undangan tidak ditemukan.');
    }

    public function test_code_must_have_eight_characters(): void
    {
        $this->asUser();

        $this->postJson('/api/circles/join', ['invite_code' => 'ABC'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.invite_code.0', 'Kode undangan harus berisi 8 karakter.');
    }

    public function test_member_cannot_join_twice(): void
    {
        $user = $this->asUser();
        $this->circle->members()->attach($user->id);

        $this->postJson('/api/circles/join', ['invite_code' => $this->circle->invite_code])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kamu sudah menjadi anggota lingkaran ini.');
    }

    public function test_full_circle_cannot_be_joined(): void
    {
        // Pemilik ditambah 9 anggota = 10 anggota.
        $this->circle->members()->attach(User::factory()->count(9)->create()->pluck('id'));
        $user = $this->asUser();

        $this->postJson('/api/circles/join', ['invite_code' => $this->circle->invite_code])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Lingkaran ini sudah penuh. Maksimal 10 anggota.');

        $this->assertFalse($this->circle->hasMember($user));
    }

    public function test_user_in_five_circles_cannot_join_another(): void
    {
        $user = $this->asUser();
        Circle::factory()->count(5)->for($user, 'owner')->create();

        $this->postJson('/api/circles/join', ['invite_code' => $this->circle->invite_code])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kamu sudah tergabung di 5 lingkaran. Keluar dari salah satunya terlebih dahulu.');
    }
}