<?php

namespace Tests\Feature\Console;

use App\Models\CheckIn;
use App\Models\Habit;
use App\Models\User;
use App\Notifications\WeeklyRecapNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Hari ini dibekukan di Senin, 14 Desember 2026 pukul 07.00. Minggu lalu: 7 sampai 13 Desember.
 */
class SendWeeklyRecapsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-14 07:00:00', 'Asia/Jakarta'));
        Notification::fake();
    }

    private function checkIns(Habit $habit, array $dates): void
    {
        foreach ($dates as $date) {
            CheckIn::factory()->for($habit)->onDate($date)->create();
        }
    }

    private function userWithWaterHabit(): User
    {
        $user = User::factory()->create(['name' => 'Leeah']);
        $water = Habit::factory()->for($user)->startedOn('2026-12-01')->create([
            'name' => 'Minum air',
            'emoji' => '💧',
        ]);
        $this->checkIns($water, ['2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11']);

        return $user;
    }

    public function test_recap_is_sent_for_last_week(): void
    {
        $user = $this->userWithWaterHabit();

        $this->artisan('recaps:weekly')
            ->expectsOutput('Rekap mingguan terkirim ke 1 pengguna untuk minggu 2026-12-07 sampai 2026-12-13.')
            ->assertSuccessful();

        Notification::assertSentTo($user, WeeklyRecapNotification::class, function ($notification) {
            return $notification->weekStart->toDateString() === '2026-12-07'
                && $notification->rows[0]['completed'] === 5
                && $notification->rows[0]['scheduled'] === 7
                && $notification->rows[0]['rate'] === 71;
        });

        $this->assertSame('2026-12-07', $user->fresh()->last_recap_week->toDateString());
    }

    public function test_mail_content_is_in_indonesian(): void
    {
        $user = $this->userWithWaterHabit();
        $weekly = Habit::factory()->for($user)->timesPerWeek(3)->startedOn('2026-12-01')->create([
            'name' => 'Olahraga',
            'emoji' => '🏃',
        ]);
        $this->checkIns($weekly, ['2026-12-07', '2026-12-08', '2026-12-09']);

        $this->artisan('recaps:weekly')->assertSuccessful();

        Notification::assertSentTo($user, WeeklyRecapNotification::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);

            $this->assertSame('Rekap mingguan Rutinku: 7 Desember sampai 13 Desember 2026', $mail->subject);
            $this->assertSame('Halo, Leeah!', $mail->greeting);
            $this->assertContains('💧 Minum air: 5 dari 7 hari terjadwal (71%).', $mail->introLines);
            $this->assertContains('🏃 Olahraga: target mingguan tercapai (3 kali).', $mail->introLines);
            $this->assertContains('Rata-rata keberhasilan: 86%.', $mail->introLines);

            return true;
        });
    }

    public function test_recap_is_not_sent_twice_for_the_same_week(): void
    {
        $user = $this->userWithWaterHabit();

        $this->artisan('recaps:weekly')->assertSuccessful();
        $this->artisan('recaps:weekly')
            ->expectsOutput('Rekap mingguan terkirim ke 0 pengguna untuk minggu 2026-12-07 sampai 2026-12-13.')
            ->assertSuccessful();

        Notification::assertSentToTimes($user, WeeklyRecapNotification::class, 1);
    }

    public function test_users_without_recap_or_eligible_habits_are_skipped(): void
    {
        $optedOut = User::factory()->withoutWeeklyRecap()->create();
        Habit::factory()->for($optedOut)->startedOn('2026-12-01')->create();

        $onlyArchived = User::factory()->create();
        Habit::factory()->for($onlyArchived)->archived()->startedOn('2026-12-01')->create();

        $startedToday = User::factory()->create();
        Habit::factory()->for($startedToday)->startedOn('2026-12-14')->create();

        $noHabits = User::factory()->create();

        $this->artisan('recaps:weekly')
            ->expectsOutput('Rekap mingguan terkirim ke 0 pengguna untuk minggu 2026-12-07 sampai 2026-12-13.')
            ->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_manual_week_option_does_not_mark_recap_as_sent(): void
    {
        $user = $this->userWithWaterHabit();

        $this->artisan('recaps:weekly', ['--week' => '2026-12-09'])
            ->expectsOutput('Rekap mingguan terkirim ke 1 pengguna untuk minggu 2026-12-07 sampai 2026-12-13.')
            ->assertSuccessful();

        $this->assertNull($user->fresh()->last_recap_week);
    }

    public function test_command_is_scheduled_every_monday_morning(): void
    {
        // Satu baris schedule:list memuat jadwal dan perintah sekaligus, jadi dicek dalam satu expectation.
        $this->artisan('schedule:list')
            ->expectsOutputToContain('0 7 * * 1  php artisan recaps:weekly')
            ->assertSuccessful();
    }
}