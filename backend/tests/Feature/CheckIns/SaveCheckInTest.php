<?php

namespace Tests\Feature\CheckIns;

use App\Models\CheckIn;
use App\Models\Habit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaveCheckInTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Habit $water; // jenis hitungan, target 8 gelas
    private Habit $run;   // jenis centang

    protected function setUp(): void
    {
        parent::setUp();

        // Waktu dibekukan: Kamis, 10 Desember 2026 pukul 10.00 WIB.
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));

        $this->user = $this->asUser();
        $this->water = Habit::factory()->for($this->user)->countType(8, 'gelas')
            ->startedOn('2026-12-01')->create(['name' => 'Minum air']);
        $this->run = Habit::factory()->for($this->user)
            ->startedOn('2026-12-01')->create(['name' => 'Lari pagi']);
    }

    private function url(Habit $habit, string $date): string
    {
        return "/api/habits/{$habit->id}/check-ins/{$date}";
    }

    public function test_guest_cannot_check_in(): void
    {
        $this->app['auth']->forgetGuards();

        $this->putJson($this->url($this->water, '2026-12-10'), ['count' => 1])
            ->assertUnauthorized();
    }

    public function test_user_can_record_count_check_in(): void
    {
        $this->putJson($this->url($this->water, '2026-12-10'), [
            'count' => 4,
            'note' => 'Pagi dua gelas',
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Check-in berhasil dicatat.')
            ->assertJsonPath('data.habit_id', $this->water->id)
            ->assertJsonPath('data.date', '2026-12-10')
            ->assertJsonPath('data.count', 4)
            ->assertJsonPath('data.target_count', 8)
            ->assertJsonPath('data.is_completed', false)
            ->assertJsonPath('data.note', 'Pagi dua gelas');
    }

    public function test_sending_again_updates_instead_of_duplicating(): void
    {
        $url = $this->url($this->water, '2026-12-10');

        $this->putJson($url, ['count' => 4, 'note' => 'Pagi dua gelas'])->assertCreated();

        $this->putJson($url, ['count' => 8])
            ->assertOk()
            ->assertJsonPath('message', 'Check-in berhasil diperbarui.')
            ->assertJsonPath('data.count', 8)
            ->assertJsonPath('data.is_completed', true)
            ->assertJsonPath('data.note', 'Pagi dua gelas');

        $this->assertSame(1, CheckIn::where('habit_id', $this->water->id)->count());
    }

    public function test_note_can_be_cleared_by_sending_null(): void
    {
        $url = $this->url($this->water, '2026-12-10');
        $this->putJson($url, ['count' => 4, 'note' => 'Pagi dua gelas'])->assertCreated();

        $this->putJson($url, ['count' => 4, 'note' => null])
            ->assertOk()
            ->assertJsonPath('data.note', null);
    }

    public function test_check_habit_always_stores_one(): void
    {
        $this->putJson($this->url($this->run, '2026-12-10'), ['count' => 50])
            ->assertCreated()
            ->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.target_count', 1)
            ->assertJsonPath('data.is_completed', true);
    }

    public function test_backfill_is_allowed_up_to_two_days(): void
    {
        $this->putJson($this->url($this->run, '2026-12-08'))->assertCreated();

        $this->putJson($this->url($this->run, '2026-12-07'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Check-in hanya bisa dicatat untuk hari ini dan 2 hari sebelumnya.');
    }

    public function test_future_date_is_rejected(): void
    {
        $this->putJson($this->url($this->run, '2026-12-11'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Tidak bisa mencatat check-in untuk tanggal yang akan datang.');
    }

    public function test_date_before_start_date_is_rejected(): void
    {
        $habit = Habit::factory()->for($this->user)->startedOn('2026-12-09')->create();

        $this->putJson($this->url($habit, '2026-12-08'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Tanggal ini sebelum kebiasaan dimulai.');

        $this->putJson($this->url($habit, '2026-12-09'))->assertCreated();
    }

    public function test_invalid_date_format_is_rejected(): void
    {
        $this->putJson($this->url($this->run, '10-12-2026'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Tanggal harus berformat TTTT-BB-HH, misalnya 2026-12-11.');
    }

    public function test_count_is_required_and_limited_for_count_habit(): void
    {
        $url = $this->url($this->water, '2026-12-10');

        $this->putJson($url, [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.count.0', 'Jumlah wajib diisi.');

        $this->putJson($url, ['count' => 0])
            ->assertUnprocessable()
            ->assertJsonPath('errors.count.0', 'Jumlah harus bernilai 1 sampai 999.');

        $this->putJson($url, ['count' => 1000])
            ->assertUnprocessable()
            ->assertJsonPath('errors.count.0', 'Jumlah harus bernilai 1 sampai 999.');
    }

    public function test_note_is_limited_to_255_characters(): void
    {
        $this->putJson($this->url($this->run, '2026-12-10'), ['note' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.note.0', 'Catatan tidak boleh lebih dari 255 karakter.');
    }

    public function test_archived_habit_cannot_be_checked_in(): void
    {
        $this->water->update(['archived_at' => now()]);

        $this->putJson($this->url($this->water, '2026-12-10'), ['count' => 4])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kebiasaan yang diarsipkan tidak bisa dicatat. Pulihkan dulu kebiasaannya.');

        $this->assertDatabaseCount('check_ins', 0);
    }

    public function test_habit_of_another_user_returns_404_before_validation(): void
    {
        $other = Habit::factory()->create();

        $this->putJson($this->url($other, 'bukan-tanggal'))
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_today_follows_jakarta_timezone_after_midnight(): void
    {
        // 00.30 WIB tanggal 11 = 17.30 UTC tanggal 10. Hari ini harus tanggal 11, bukan 10.
        Carbon::setTestNow(Carbon::parse('2026-12-11 00:30:00', 'Asia/Jakarta'));

        $this->putJson($this->url($this->run, '2026-12-11'))->assertCreated();

        $this->putJson($this->url($this->run, '2026-12-12'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Tidak bisa mencatat check-in untuk tanggal yang akan datang.');
    }
}