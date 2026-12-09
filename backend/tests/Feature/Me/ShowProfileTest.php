<?php

namespace Tests\Feature\Me;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_see_profile(): void
    {
        $this->getJson('/api/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Silakan masuk terlebih dahulu.');
    }

    public function test_user_can_see_own_profile(): void
    {
        $user = $this->asUser();

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.weekly_recap', true)
            ->assertJsonMissingPath('data.password');
    }
}