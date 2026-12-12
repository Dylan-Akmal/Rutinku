<?php

namespace Tests\Feature\Circles;

use App\Models\Circle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAndListCirclesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_circle(): void
    {
        $this->postJson('/api/circles', ['name' => 'Teman Kos'])->assertUnauthorized();
    }

    public function test_user_can_create_circle_and_becomes_owner_member(): void
    {
        $user = $this->asUser();

        $response = $this->postJson('/api/circles', ['name' => '  Teman Kos  '])
            ->assertCreated()
            ->assertJsonPath('message', 'Lingkaran berhasil dibuat.')
            ->assertJsonPath('data.name', 'Teman Kos')
            ->assertJsonPath('data.is_owner', true)
            ->assertJsonPath('data.member_count', 1)
            ->assertJsonPath('data.max_members', 10);

        $this->assertMatchesRegularExpression(
            '/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{8}$/',
            $response->json('data.invite_code')
        );

        $circle = Circle::firstOrFail();
        $this->assertTrue($circle->isOwnedBy($user));
        $this->assertTrue($circle->hasMember($user));
    }

    public function test_circle_name_is_validated(): void
    {
        $this->asUser();

        $this->postJson('/api/circles', ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Nama wajib diisi.');

        $this->postJson('/api/circles', ['name' => 'AB'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Nama harus berisi 3 sampai 50 karakter.');
    }

    public function test_user_cannot_be_in_more_than_five_circles(): void
    {
        $user = $this->asUser();
        Circle::factory()->count(5)->for($user, 'owner')->create();

        $this->postJson('/api/circles', ['name' => 'Lingkaran keenam'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kamu sudah tergabung di 5 lingkaran. Keluar dari salah satunya terlebih dahulu.');

        $this->assertSame(5, Circle::count());
    }

    public function test_list_shows_only_circles_the_user_belongs_to(): void
    {
        $user = $this->asUser();

        $mine = Circle::factory()->for($user, 'owner')->create();
        $mine->members()->attach(User::factory()->create()->id);

        $joined = Circle::factory()->create();
        $joined->members()->attach($user->id);

        Circle::factory()->create(); // bukan anggota

        $this->getJson('/api/circles')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.is_owner', true)
            ->assertJsonPath('data.0.member_count', 2)
            ->assertJsonPath('data.1.id', $joined->id)
            ->assertJsonPath('data.1.is_owner', false)
            ->assertJsonPath('meta.max_circles', 5);
    }
}