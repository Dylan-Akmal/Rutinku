<?php

namespace App\Http\Controllers\Api\Habits;

use App\Http\Controllers\Controller;
use App\Models\Habit;
use App\Services\StreakCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HabitHeatmapController extends Controller
{
    public function __invoke(Request $request, int $habit, StreakCalculator $calculator): JsonResponse
    {
        // Kepemilikan dicek lebih dulu agar kebiasaan orang lain selalu 404.
        $habit = Habit::ownedBy($request->user())->findOrFail($habit);
        $today = CarbonImmutable::parse(today()->toDateString());

        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,'.$today->year],
        ], [
            'year.between' => 'Tahun harus di antara 2000 dan '.$today->year.'.',
        ]);

        $year = (int) ($validated['year'] ?? $today->year);
        $from = CarbonImmutable::create($year, 1, 1);
        $to = CarbonImmutable::create($year, 12, 31);

        $counts = $calculator->loadCounts($habit, $to->lt($today) ? $to : $today, $from);
        $days = $calculator->heatmap($habit, $counts, $from, $to, $today);

        $summary = ['done' => 0, 'partial' => 0, 'missed' => 0];
        foreach ($days as $day) {
            if (isset($summary[$day['status']])) {
                $summary[$day['status']]++;
            }
        }

        return response()->json([
            'habit_id' => $habit->id,
            'year' => $year,
            'summary' => $summary,
            'days' => $days,
        ]);
    }
}