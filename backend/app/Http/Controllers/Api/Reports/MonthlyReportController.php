<?php

namespace App\Http\Controllers\Api\Reports;

use App\Http\Controllers\Controller;
use App\Models\Habit;
use App\Services\StreakCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MonthlyReportController extends Controller
{
    public function __invoke(Request $request, StreakCalculator $calculator): JsonResponse
    {
        $today = CarbonImmutable::parse(today()->toDateString());

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ], [
            'month.date_format' => 'Bulan harus berformat TTTT-BB, misalnya 2026-12.',
        ]);

        $monthKey = $validated['month'] ?? $today->format('Y-m');

        // Dibandingkan sebagai teks TTTT-BB agar aman dari tanggal 29 sampai 31.
        if ($monthKey > $today->format('Y-m')) {
            throw ValidationException::withMessages([
                'month' => 'Laporan untuk bulan yang akan datang belum tersedia.',
            ]);
        }

        $monthStart = CarbonImmutable::parse($monthKey.'-01');
        $monthEnd = $monthStart->endOfMonth()->startOfDay();
        $lastDay = $monthEnd->lt($today) ? $monthEnd : $today;

        // Check-in dimuat sampai 6 hari setelah akhir bulan untuk minggu yang Seninnya ada di bulan ini.
        $habits = Habit::ownedBy($request->user())
            ->where('start_date', '<=', $monthEnd->toDateString())
            ->with(['checkIns' => fn ($query) => $query->whereBetween('check_date', [
                $monthStart->toDateString(),
                $monthEnd->addDays(6)->toDateString(),
            ])])
            ->orderBy('id')
            ->get();

        $days = [];
        for ($day = $monthStart; $day->lte($lastDay); $day = $day->addDay()) {
            $days[$day->toDateString()] = ['date' => $day->toDateString(), 'done' => 0, 'partial' => 0, 'missed' => 0];
        }

        $rows = [];
        $rates = [];
        $completedDays = 0;

        foreach ($habits as $habit) {
            $counts = $habit->checkIns
                ->mapWithKeys(fn ($checkIn) => [$checkIn->check_date->toDateString() => $checkIn->count])
                ->all();

            $period = $calculator->period($habit, $counts, $monthStart, $monthEnd, $today);

            if ($period['rate'] !== null) {
                $rates[] = $period['rate'];
            }
            $completedDays += $period['completed_days'];

            foreach ($calculator->heatmap($habit, $counts, $monthStart, $lastDay, $today) as $cell) {
                if (isset($days[$cell['date']][$cell['status']])) {
                    $days[$cell['date']][$cell['status']]++;
                }
            }

            $rows[] = [
                'id' => $habit->id,
                'name' => $habit->name,
                'emoji' => $habit->emoji,
                'color' => $habit->color,
                'goal_type' => $habit->goal_type,
                'frequency_type' => $habit->frequency_type,
                'is_archived' => $habit->isArchived(),
                ...$period,
            ];
        }

        return response()->json([
            'month' => $monthKey,
            'overall' => [
                'habit_count' => count($rows),
                'average_rate' => $rates === [] ? null : (int) round(array_sum($rates) / count($rates)),
                'completed_days' => $completedDays,
            ],
            'habits' => $rows,
            'days' => array_values($days),
        ]);
    }
}