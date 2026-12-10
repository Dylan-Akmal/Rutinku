<?php

namespace App\Http\Controllers\Api\Habits;

use App\Http\Controllers\Controller;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArchiveHabitController extends Controller
{
    public function __invoke(Request $request, int $habit): JsonResponse
    {
        $habit = Habit::ownedBy($request->user())->findOrFail($habit);

        if ($habit->isArchived()) {
            return response()->json(['message' => 'Kebiasaan ini sudah diarsipkan.'], 409);
        }

        $habit->update(['archived_at' => now()]);

        return response()->json([
            'message' => 'Kebiasaan berhasil diarsipkan.',
            'data' => new HabitResource($habit),
        ]);
    }
}