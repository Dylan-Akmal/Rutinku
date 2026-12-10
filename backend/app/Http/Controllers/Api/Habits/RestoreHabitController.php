<?php

namespace App\Http\Controllers\Api\Habits;

use App\Http\Controllers\Controller;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RestoreHabitController extends Controller
{
    public function __invoke(Request $request, int $habit): JsonResponse
    {
        $user = $request->user();
        $habit = Habit::ownedBy($user)->findOrFail($habit);

        if (! $habit->isArchived()) {
            return response()->json(['message' => 'Kebiasaan ini tidak sedang diarsipkan.'], 409);
        }

        if (Habit::ownedBy($user)->active()->count() >= Habit::MAX_ACTIVE_PER_USER) {
            return response()->json([
                'message' => 'Batas '.Habit::MAX_ACTIVE_PER_USER.' kebiasaan aktif sudah tercapai. Arsipkan kebiasaan lain terlebih dahulu.',
            ], 409);
        }

        $habit->update(['archived_at' => null]);

        return response()->json([
            'message' => 'Kebiasaan berhasil dipulihkan.',
            'data' => new HabitResource($habit),
        ]);
    }
}