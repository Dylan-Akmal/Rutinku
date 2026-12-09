<?php

namespace Tests\Feature\Me;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_name_and_weekly_recap(): void
    {
        $user = $this->asUser();

        $this->putJson('/api/me', ['name' => 'Leeah Putri', 'weekly_recap' => false])
            ->assertOk()
            ->assertJsonPath('message', 'Profil berhasil diperbarui.')
            ->assertJsonPath('user.name', 'Leeah Putri')
            ->assertJsonPath('user.weekly_recap', false);

        $user->refresh();
        $this->assertSame('Leeah Putri', $user->name);
        $this->assertFalse($user->weekly_recap);
    }

    public function test_partial_update_keeps_other_fields(): void
    {
        $user = $this->asUser(User::factory()->create(['name' => 'Leeah']));

        $this->putJson('/api/me', ['weekly_recap' => false])->assertOk();

        $this->assertSame('Leeah', $user->fresh()->name);
    }

    public function test_user_can_keep_own_email(): void
    {
        $user = $this->asUser();

        $this->putJson('/api/me', ['email' => strtoupper($user->email)])
            ->assertOk()
            ->assertJsonPath('user.email', $user->email);
    }

    public function test_email_used_by_another_user_is_rejected(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);
        $this->asUser();

        $this->putJson('/api/me', ['email' => 'dipakai@example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email sudah digunakan.');
    }

    public function test_weekly_recap_must_be_boolean(): void
    {
        $this->asUser();

        $this->putJson('/api/me', ['weekly_recap' => 'bukan'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.weekly_recap.0', 'Rekap mingguan harus bernilai benar atau salah.');
    }
}