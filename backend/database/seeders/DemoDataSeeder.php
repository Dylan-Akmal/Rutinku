<?php

namespace Database\Seeders;

use App\Models\CheckIn;
use App\Models\Circle;
use App\Models\Habit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data demo untuk tangkapan layar dan uji coba. Tanggal selalu relatif terhadap hari ini,
 * jadi heatmap dan streak terlihat penuh kapan pun seeder dijalankan.
 */
class DemoDataSeeder extends Seeder
{
    public const PASSWORD = 'rahasia123';

    public const EMAILS = [
        'leeah@rutinku.test',
        'dylan@rutinku.test',
        'bima@rutinku.test',
    ];

    private CarbonImmutable $today;

    public function run(): void
    {
        // Angka acak dikunci agar data demo selalu sama setiap kali seeder dijalankan.
        mt_srand(2026);
        $this->today = CarbonImmutable::parse(today()->toDateString());

        DB::transaction(function () {
            // Akun demo lama dihapus dulu (kebiasaan, check-in, dan lingkarannya ikut terhapus lewat cascade).
            User::whereIn('email', self::EMAILS)->get()->each->delete();

            $leeah = $this->user('Leeah', 'leeah@rutinku.test');
            $dylan = $this->user('Dylan', 'dylan@rutinku.test');
            $bima = $this->user('Bima', 'bima@rutinku.test');

            $water = $this->habit($leeah, [
                'name' => 'Minum air',
                'emoji' => '💧',
                'color' => '#0EA5E9',
                'goal_type' => Habit::GOAL_COUNT,
                'target_count' => 8,
                'unit' => 'gelas',
                'frequency_type' => Habit::FREQ_DAILY,
                'reminder_time' => '07:00',
            ], 75, fn (CarbonImmutable $day, int $ago) => match (true) {
                $ago === 0 => 5,          // hari ini baru 5 dari 8 gelas
                $ago <= 11 => 8,          // streak 11 hari terakhir
                $this->chance(80) => 8,
                $this->chance(50) => mt_rand(3, 7),
                default => 0,
            });

            $run = $this->habit($leeah, [
                'name' => 'Lari pagi',
                'emoji' => '🏃',
                'color' => '#22C55E',
                'goal_type' => Habit::GOAL_CHECK,
                'frequency_type' => Habit::FREQ_WEEKDAYS,
                'days_of_week' => [1, 3, 5],
                'reminder_time' => '05:30',
            ], 75, function (CarbonImmutable $day, int $ago) {
                if (! in_array($day->dayOfWeekIso, [1, 3, 5], true) || $ago === 0) {
                    return 0;
                }

                return ($ago <= 14 || $this->chance(75)) ? 1 : 0;
            });

            $this->habit($leeah, [
                'name' => 'Baca buku',
                'emoji' => '📖',
                'color' => '#6366F1',
                'goal_type' => Habit::GOAL_COUNT,
                'target_count' => 20,
                'unit' => 'halaman',
                'frequency_type' => Habit::FREQ_DAILY,
                'reminder_time' => '21:00',
            ], 60, fn (CarbonImmutable $day, int $ago) => match (true) {
                $ago === 0 => 0,
                $ago <= 4 => 20,
                $this->chance(70) => 20,
                $this->chance(50) => mt_rand(5, 19),
                default => 0,
            });

            $this->habit($leeah, [
                'name' => 'Meditasi',
                'emoji' => '🧘',
                'color' => '#14B8A6',
                'goal_type' => Habit::GOAL_CHECK,
                'frequency_type' => Habit::FREQ_TIMES_PER_WEEK,
                'times_per_week' => 3,
            ], 45, fn (CarbonImmutable $day, int $ago) => ($ago > 0 && $this->chance(48)) ? 1 : 0);

            $this->habit($leeah, [
                'name' => 'Tidur sebelum 23.00',
                'emoji' => '🌙',
                'color' => '#EAB308',
                'goal_type' => Habit::GOAL_CHECK,
                'frequency_type' => Habit::FREQ_DAILY,
                'reminder_time' => '22:30',
            ], 30, fn (CarbonImmutable $day, int $ago) => ($ago > 0 && $this->chance(65)) ? 1 : 0);

            // Kebiasaan lama yang sudah diarsipkan, untuk contoh halaman arsip dan laporan bulan lalu.
            $this->habit($leeah, [
                'name' => 'Latihan gitar',
                'emoji' => '🎸',
                'color' => '#EC4899',
                'goal_type' => Habit::GOAL_CHECK,
                'frequency_type' => Habit::FREQ_WEEKDAYS,
                'days_of_week' => [2, 4, 6],
            ], 120, fn (CarbonImmutable $day, int $ago) => (in_array($day->dayOfWeekIso, [2, 4, 6], true) && $this->chance(60)) ? 1 : 0, 40);

            $coding = $this->habit($dylan, [
                'name' => 'Ngoding satu jam',
                'emoji' => '💻',
                'color' => '#F97316',
                'goal_type' => Habit::GOAL_CHECK,
                'frequency_type' => Habit::FREQ_DAILY,
            ], 60, fn (CarbonImmutable $day, int $ago) => ($ago === 0 || $this->chance(85)) ? 1 : 0);

            $this->habit($dylan, [
                'name' => 'Gym',
                'emoji' => '🏋️',
                'color' => '#EF4444',
                'goal_type' => Habit::GOAL_CHECK,
                'frequency_type' => Habit::FREQ_TIMES_PER_WEEK,
                'times_per_week' => 3,
            ], 60, fn (CarbonImmutable $day, int $ago) => $this->chance(45) ? 1 : 0);

            $walk = $this->habit($bima, [
                'name' => 'Jalan kaki 30 menit',
                'emoji' => '🚶',
                'color' => '#22C55E',
                'goal_type' => Habit::GOAL_CHECK,
                'frequency_type' => Habit::FREQ_DAILY,
            ], 40, fn (CarbonImmutable $day, int $ago) => $this->chance(70) ? 1 : 0);

            $circle = $leeah->ownedCircles()->create([
                'name' => 'Teman Kos',
                'invite_code' => Circle::generateInviteCode(),
            ]);
            $circle->members()->attach([$leeah->id, $dylan->id, $bima->id]);
            $circle->habits()->attach([$water->id, $run->id, $coding->id, $walk->id]);
        });

        $this->command?->info('Data demo Rutinku siap.');
        $this->command?->line('Akun demo (kata sandi '.self::PASSWORD.'): '.implode(', ', self::EMAILS));
    }

    private function user(string $name, string $email): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => self::PASSWORD,
            'weekly_recap' => true,
        ]);
    }

    /**
     * @param  callable(CarbonImmutable, int): int  $countFor  jumlah check-in untuk tanggal tertentu, 0 berarti tidak ada
     */
    private function habit(User $user, array $attributes, int $startedDaysAgo, callable $countFor, ?int $archivedDaysAgo = null): Habit
    {
        $habit = $user->habits()->create([
            'target_count' => 1,
            'unit' => null,
            'days_of_week' => null,
            'times_per_week' => null,
            'reminder_time' => null,
            ...$attributes,
            'start_date' => $this->today->subDays($startedDaysAgo)->toDateString(),
            'archived_at' => $archivedDaysAgo === null ? null : $this->today->subDays($archivedDaysAgo)->setTime(20, 0),
        ]);

        $rows = [];
        $now = now();

        for ($ago = $startedDaysAgo; $ago >= ($archivedDaysAgo ?? 0); $ago--) {
            $count = (int) $countFor($this->today->subDays($ago), $ago);

            if ($count > 0) {
                $rows[] = [
                    'habit_id' => $habit->id,
                    'check_date' => $this->today->subDays($ago)->toDateString(),
                    'count' => $count,
                    'note' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            CheckIn::insert($chunk);
        }

        return $habit;
    }

    private function chance(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }
}