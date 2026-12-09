<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    /**
     * Masuk sebagai user (token tiruan Sanctum). Cocok untuk endpoint biasa.
     */
    protected function asUser(?User $user = null): User
    {
        $user ??= User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * Buat token sungguhan. Dipakai untuk endpoint yang membaca atau menghapus token.
     */
    protected function tokenFor(User $user, string $device = 'tes'): string
    {
        return $user->createToken($device)->plainTextToken;
    }
}