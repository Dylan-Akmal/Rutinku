<?php

namespace Tests\Feature\Me;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpdatePasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['password' => 'rahasia123']);
    }

    public function test_password_is_changed_and_other_tokens_are_revoked(): void
    {
        $this->user->createToken('ponsel-lama');
        $this->user->createToken('laptop');
        $token = $this->tokenFor($this->user, 'postman');

        $this->withToken($token)
            ->putJson('/api/me/password', [
                'current_password' => 'rahasia123',
                'password' => 'rahasia456',
                'password_confirmation' => 'rahasia456',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Kata sandi berhasil diubah. Sesi di perangkat lain telah dikeluarkan.');

        $this->assertTrue(Hash::check('rahasia456', $this->user->fresh()->password));
        $this->assertSame(['postman'], $this->user->tokens()->pluck('name')->all());
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $this->withToken($this->tokenFor($this->user))
            ->putJson('/api/me/password', [
                'current_password' => 'salah1234',
                'password' => 'rahasia456',
                'password_confirmation' => 'rahasia456',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'Kata sandi lama salah.');

        $this->assertTrue(Hash::check('rahasia123', $this->user->fresh()->password));
    }

    public function test_new_password_must_differ_from_current(): void
    {
        $this->withToken($this->tokenFor($this->user))
            ->putJson('/api/me/password', [
                'current_password' => 'rahasia123',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'Kata sandi dan kata sandi lama harus berbeda.');
    }

    public function test_new_password_must_be_confirmed(): void
    {
        $this->withToken($this->tokenFor($this->user))
            ->putJson('/api/me/password', [
                'current_password' => 'rahasia123',
                'password' => 'rahasia456',
                'password_confirmation' => 'rahasia789',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'Konfirmasi kata sandi tidak cocok.');
    }
}