<?php

namespace App\Http\Controllers\Api\Habits;

use App\Http\Controllers\Controller;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use Illuminate\Http\Request;

class ShowHabitController extends Controller
{
    public function __invoke(Request $request, int $habit): HabitResource
    {
        $habit = Habit::ownedBy($request->user())->findOrFail($habit);

        return new HabitResource($habit);
    }
}