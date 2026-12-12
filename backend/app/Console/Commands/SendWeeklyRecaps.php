<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\WeeklyRecapNotification;
use App\Services\StreakCalculator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;

class SendWeeklyRecaps extends Command
{
    protected $signature = 'recaps:weekly
        {--week= : Tanggal di dalam minggu yang ingin direkap, untuk uji manual. Tidak menandai rekap sebagai terkirim.}';

    protected $description = 'Kirim email rekap mingguan ke pengguna yang mengaktifkannya';

    public function handle(StreakCalculator $calculator): int
    {
        $today = CarbonImmutable::parse(today()->toDateString());
        $manual = $this->option('week') !== null;

        $weekStart = $manual
            ? CarbonImmutable::parse($this->option('week'))->startOfWeek(CarbonInterface::MONDAY)
            : $today->startOfWeek(CarbonInterface::MONDAY)->subWeek();
        $weekEnd = $weekStart->addDays(6);

        $query = User::query()
            ->where('weekly_recap', true)
            ->whereHas('habits', fn ($habits) => $habits->active()->where('start_date', '<=', $weekEnd->toDateString()));

        if (! $manual) {
            // Lewati pengguna yang rekap minggu ini sudah terkirim.
            $query->where(fn ($users) => $users
                ->whereNull('last_recap_week')
                ->orWhere('last_recap_week', '<', $weekStart->toDateString()));
        }

        $sent = 0;

        $query->chunkById(100, function ($users) use ($calculator, $weekStart, $weekEnd, $today, $manual, &$sent) {
            foreach ($users as $user) {
                $habits = $user->habits()
                    ->active()
                    ->where('start_date', '<=', $weekEnd->toDateString())
                    ->with(['checkIns' => fn ($checkIns) => $checkIns->whereBetween('check_date', [
                        $weekStart->toDateString(),
                        $weekEnd->toDateString(),
                    ])])
                    ->orderBy('id')
                    ->get();

                $rows = $habits->map(function ($habit) use ($calculator, $weekStart, $weekEnd, $today) {
                    $counts = $habit->checkIns
                        ->mapWithKeys(fn ($checkIn) => [$checkIn->check_date->toDateString() => $checkIn->count])
                        ->all();

                    return [
                        'emoji' => $habit->emoji,
                        'name' => $habit->name,
                        ...$calculator->period($habit, $counts, $weekStart, $weekEnd, $today),
                    ];
                })->all();

                $user->notify(new WeeklyRecapNotification($weekStart, $weekEnd, $rows));

                if (! $manual) {
                    $user->forceFill(['last_recap_week' => $weekStart->toDateString()])->save();
                }

                $sent++;
            }
        });

        $this->info("Rekap mingguan terkirim ke {$sent} pengguna untuk minggu {$weekStart->toDateString()} sampai {$weekEnd->toDateString()}.");

        return self::SUCCESS;
    }
}