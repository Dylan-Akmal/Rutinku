<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Http\Resources\CircleResource;
use App\Models\Circle;
use App\Models\Habit;
use App\Services\StreakCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowCircleController extends Controller
{
    public function __invoke(Request $request, int $circle, StreakCalculator $calculator): JsonResponse
    {
        $user = $request->user();
        $circle = Circle::forMember($user)->withCount('members')->findOrFail($circle);

        $today = CarbonImmutable::parse(today()->toDateString());
        $weekAgo = $today->subDays(6);

        // Pemilik di urutan pertama, lalu anggota sesuai waktu bergabung.
        $members = $circle->members()->get()
            ->sortBy(fn ($member) => ((int) $member->id === (int) $circle->owner_id ? '0' : '1').$member->pivot->joined_at)
            ->values();

        // Hanya kebiasaan aktif yang dibagikan. Catatan dan jam pengingat tidak pernah dikirim.
        $habits = $circle->habits()
            ->active()
            ->with(['checkIns' => fn ($query) => $query->where('check_date', '<=', $today->toDateString())])
            ->orderBy('habits.id')
            ->get()
            ->groupBy('user_id');

        $memberRows = $members->map(fn ($member) => [
            'id' => $member->id,
            'name' => $member->name,
            'is_owner' => (int) $member->id === (int) $circle->owner_id,
            'is_me' => (int) $member->id === (int) $user->id,
            'joined_at' => CarbonImmutable::parse($member->pivot->joined_at)->toIso8601String(),
            'habits' => collect($habits->get($member->id, []))
                ->map(fn (Habit $habit) => $this->progress($habit, $calculator, $today, $weekAgo))
                ->values()
                ->all(),
        ])->all();

        return response()->json([
            'data' => [
                ...(new CircleResource($circle))->resolve($request),
                'members' => $memberRows,
            ],
        ]);
    }

    private function progress(Habit $habit, StreakCalculator $calculator, CarbonImmutable $today, CarbonImmutable $weekAgo): array
    {
        $counts = $habit->checkIns
            ->mapWithKeys(fn ($checkIn) => [$checkIn->check_date->toDateString() => $checkIn->count])
            ->all();

        $stats = $calculator->calculate($habit, $counts, $today);
        $lastWeek = $calculator->heatmap($habit, $counts, $weekAgo, $today, $today);

        return [
            'id' => $habit->id,
            'name' => $habit->name,
            'emoji' => $habit->emoji,
            'color' => $habit->color,
            'goal_type' => $habit->goal_type,
            'target_count' => $habit->target_count,
            'unit' => $habit->unit,
            'frequency_type' => $habit->frequency_type,
            'today' => [
                'count' => $stats['today']['count'],
                'is_completed' => $stats['today']['is_completed'],
            ],
            'current_streak' => $stats['current_streak'],
            'streak_unit' => $stats['streak_unit'],
            'last_7_days' => array_map(
                fn ($day) => ['date' => $day['date'], 'status' => $day['status']],
                $lastWeek
            ),
        ];
    }
}