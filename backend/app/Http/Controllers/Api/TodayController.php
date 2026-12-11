<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use App\Services\StreakCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TodayController extends Controller
{
    public function __invoke(Request $request, StreakCalculator $calculator): JsonResponse
    {
        $today = today();

        // Semua check-in dimuat sekaligus agar tidak ada satu query per kebiasaan.
        $habits = Habit::ownedBy($request->user())
            ->active()
            ->with(['checkIns' => fn ($query) => $query->where('check_date', '<=', $today->toDateString())])
            ->orderBy('id')
            ->get();

        $items = [];
        $doneCount = 0;

        foreach ($habits as $habit) {
            $counts = $habit->checkIns
                ->mapWithKeys(fn ($checkIn) => [$checkIn->check_date->toDateString() => $checkIn->count])
                ->all();

            $stats = $calculator->calculate($habit, $counts, $today);

            if (! $stats['today']['is_scheduled']) {
                continue;
            }

            $weekDone = $stats['this_week'] !== null
                && $stats['this_week']['done'] >= $stats['this_week']['target'];
            $isDone = $stats['today']['is_completed'] || $weekDone;

            if ($isDone) {
                $doneCount++;
            }

            $items[] = [
                ...(new HabitResource($habit))->resolve($request),
                'progress' => [
                    'count' => $stats['today']['count'],
                    'is_completed' => $stats['today']['is_completed'],
                    'is_done' => $isDone,
                    'current_streak' => $stats['current_streak'],
                    'streak_unit' => $stats['streak_unit'],
                    'this_week' => $stats['this_week'],
                ],
            ];
        }

        return response()->json([
            'date' => $today->toDateString(),
            'summary' => [
                'total' => count($items),
                'done' => $doneCount,
            ],
            'data' => $items,
        ]);
    }
}