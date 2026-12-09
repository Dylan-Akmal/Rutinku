<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email' => 'leeah@example.com',
            'password' => 'rahasia123',
        ]);
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'leeah@example.com',
            'password' => 'rahasia123',
            'device_name' => 'ponsel',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Berhasil masuk.')
            ->assertJsonPath('user.id', $this->user->id)
            ->assertJsonStructure(['token']);

        $this->assertSame(['ponsel'], $this->user->tokens()->pluck('name')->all());
    }

    public function test_email_is_case_insensitive(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => ' LEEAH@example.com ',
            'password' => 'rahasia123',
        ])->assertOk();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'leeah@example.com',
            'password' => 'salah1234',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');

        $this->assertSame(0, $this->user->tokens()->count());
    }

    public function test_unknown_email_gets_the_same_message(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'tidakada@example.com',
            'password' => 'rahasia123',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_is_throttled_after_ten_attempts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'leeah@example.com',
                'password' => 'salah1234',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', [
            'email' => 'leeah@example.com',
            'password' => 'rahasia123',
        ])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Coba lagi dalam satu menit.');
    }
}