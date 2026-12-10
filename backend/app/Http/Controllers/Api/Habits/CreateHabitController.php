<?php

namespace App\Http\Controllers\Api\Habits;

use App\Http\Controllers\Controller;
use App\Http\Requests\Habits\SaveHabitRequest;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use Illuminate\Http\JsonResponse;

class CreateHabitController extends Controller
{
    public function __invoke(SaveHabitRequest $request): JsonResponse
    {
        $user = $request->user();

        if (Habit::ownedBy($user)->active()->count() >= Habit::MAX_ACTIVE_PER_USER) {
            return response()->json([
                'message' => 'Batas '.Habit::MAX_ACTIVE_PER_USER.' kebiasaan aktif sudah tercapai. Arsipkan kebiasaan lain terlebih dahulu.',
            ], 409);
        }

        $habit = $user->habits()->create([
            ...$request->habitData(),
            'start_date' => today(),
        ]);

        return response()->json([
            'message' => 'Kebiasaan berhasil ditambahkan.',
            'data' => new HabitResource($habit->refresh()),
        ], 201);
    }
}