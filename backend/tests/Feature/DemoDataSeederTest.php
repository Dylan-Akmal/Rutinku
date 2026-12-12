<?php

namespace Tests\Feature;

use App\Models\CheckIn;
use App\Models\Circle;
use App\Models\Habit;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_can_be_seeded_twice_without_duplicates(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(1, Circle::count());
        $this->assertSame(3, Circle::first()->members()->count());
        $this->assertSame(4, Circle::first()->habits()->count());
        $this->assertGreaterThan(100, CheckIn::count());

        $leeah = User::where('email', 'leeah@rutinku.test')->firstOrFail();
        $this->assertSame(5, Habit::ownedBy($leeah)->active()->count());
        $this->assertSame(1, Habit::ownedBy($leeah)->archived()->count());
    }

    public function test_demo_account_works_through_the_api(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->postJson('/api/auth/login', [
            'email' => 'leeah@rutinku.test',
            'password' => DemoDataSeeder::PASSWORD,
        ])->assertOk();

        $leeah = User::where('email', 'leeah@rutinku.test')->firstOrFail();
        $water = Habit::ownedBy($leeah)->where('name', 'Minum air')->firstOrFail();
        $this->asUser($leeah);

        $this->getJson('/api/today')
            ->assertOk()
            ->assertJsonPath('summary.total', fn (int $total) => $total >= 4);

        $this->getJson("/api/habits/{$water->id}")
            ->assertOk()
            ->assertJsonPath('stats.today.count', 5)
            ->assertJsonPath('stats.current_streak', fn (int $streak) => $streak >= 11);
    }
}