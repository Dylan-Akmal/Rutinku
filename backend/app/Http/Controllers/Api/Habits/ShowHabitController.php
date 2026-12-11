<?php

namespace App\Http\Controllers\Api\Habits;

use App\Http\Controllers\Controller;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use App\Services\StreakCalculator;
use Illuminate\Http\Request;

class ShowHabitController extends Controller
{
    public function __invoke(Request $request, int $habit, StreakCalculator $calculator): HabitResource
    {
        $habit = Habit::ownedBy($request->user())->findOrFail($habit);

        return (new HabitResource($habit))->additional([
            'stats' => $calculator->summarize($habit),
        ]);
    }
}