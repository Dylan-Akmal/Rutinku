<?php

namespace Tests\Feature\Circles;

use App\Models\CheckIn;
use App\Models\Circle;
use App\Models\Habit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowCircleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Kamis, 10 Desember 2026.
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));
    }

    public function test_member_sees_members_and_progress_of_shared_habits_only(): void
    {
        $owner = User::factory()->create(['name' => 'Dylan']);
        $circle = Circle::factory()->for($owner, 'owner')->create(['name' => 'Teman Kos']);
        $me = User::factory()->create(['name' => 'Leeah']);
        $circle->members()->attach($me->id);

        $water = Habit::factory()->for($owner)->countType(8)->startedOn('2026-12-01')->create([
            'name' => 'Minum air',
            'reminder_time' => '07:00',
        ]);
        CheckIn::factory()->for($water)->onDate('2026-12-08')->create(['count' => 8]);
        CheckIn::factory()->for($water)->onDate('2026-12-09')->create(['count' => 8]);
        CheckIn::factory()->for($water)->onDate('2026-12-10')->create(['count' => 3, 'note' => 'catatan rahasia']);

        $archived = Habit::factory()->for($owner)->archived()->create();
        Habit::factory()->for($owner)->create(['name' => 'Tidak dibagikan']);
        $circle->habits()->attach([$water->id, $archived->id]);

        $this->asUser($me);

        $response = $this->getJson("/api/circles/{$circle->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Teman Kos')
            ->assertJsonPath('data.is_owner', false)
            ->assertJsonPath('data.member_count', 2)
            ->assertJsonCount(2, 'data.members')
            ->assertJsonPath('data.members.0.name', 'Dylan')
            ->assertJsonPath('data.members.0.is_owner', true)
            ->assertJsonPath('data.members.0.is_me', false)
            ->assertJsonPath('data.members.1.name', 'Leeah')
            ->assertJsonPath('data.members.1.is_me', true)
            ->assertJsonCount(1, 'data.members.0.habits')
            ->assertJsonPath('data.members.0.habits.0.name', 'Minum air')
            ->assertJsonPath('data.members.0.habits.0.today', ['count' => 3, 'is_completed' => false])
            ->assertJsonPath('data.members.0.habits.0.current_streak', 2)
            ->assertJsonCount(7, 'data.members.0.habits.0.last_7_days')
            ->assertJsonPath('data.members.0.habits.0.last_7_days.5', ['date' => '2026-12-09', 'status' => 'done'])
            ->assertJsonPath('data.members.0.habits.0.last_7_days.6', ['date' => '2026-12-10', 'status' => 'partial'])
            ->assertJsonMissingPath('data.members.0.habits.0.reminder_time')
            ->assertJsonCount(0, 'data.members.1.habits');

        $this->assertStringNotContainsString('catatan rahasia', $response->getContent());
        $this->assertStringNotContainsString('Tidak dibagikan', $response->getContent());
    }

    public function test_non_member_cannot_see_circle(): void
    {
        $circle = Circle::factory()->create();
        $this->asUser();

        $this->getJson("/api/circles/{$circle->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }
}