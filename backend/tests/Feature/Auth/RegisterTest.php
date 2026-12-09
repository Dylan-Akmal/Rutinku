<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Leeah',
            'email' => 'leeah@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'device_name' => 'tes',
        ], $overrides);
    }

    public function test_user_can_register_and_receives_token(): void
    {
        $this->postJson('/api/auth/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('message', 'Pendaftaran berhasil.')
            ->assertJsonPath('user.name', 'Leeah')
            ->assertJsonPath('user.email', 'leeah@example.com')
            ->assertJsonPath('user.weekly_recap', true)
            ->assertJsonMissingPath('user.password')
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'weekly_recap', 'created_at'],
                'token',
            ]);

        $user = User::where('email', 'leeah@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertTrue($user->fresh()->weekly_recap);
        $this->assertSame(['tes'], $user->tokens()->pluck('name')->all());
    }

    public function test_email_is_trimmed_and_lowercased(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['email' => '  LeeAH@Example.COM ']))
            ->assertCreated()
            ->assertJsonPath('user.email', 'leeah@example.com');

        $this->assertDatabaseHas('users', ['email' => 'leeah@example.com']);
    }

    public function test_required_fields_are_validated_in_indonesian(): void
    {
        $this->postJson('/api/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password'])
            ->assertJsonPath('errors.name.0', 'Nama wajib diisi.')
            ->assertJsonPath('errors.password.0', 'Kata sandi wajib diisi.')
            ->assertJsonPath('message', 'Nama wajib diisi. (dan 2 kesalahan lainnya)');
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'leeah@example.com']);

        $this->postJson('/api/auth/register', $this->payload())
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email sudah digunakan.');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_password_must_be_long_enough_and_confirmed(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['password' => 'pendek']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'Kata sandi minimal berisi 8 karakter.');

        $this->postJson('/api/auth/register', $this->payload(['password_confirmation' => 'berbeda123']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'Konfirmasi kata sandi tidak cocok.');
    }
}