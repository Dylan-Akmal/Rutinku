<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Models\Circle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnshareHabitController extends Controller
{
    public function __invoke(Request $request, int $circle, int $habit): JsonResponse
    {
        $user = $request->user();
        $circle = Circle::forMember($user)->findOrFail($circle);

        $shared = $circle->habits()
            ->where('habits.user_id', $user->id)
            ->whereKey($habit)
            ->exists();

        if (! $shared) {
            return response()->json(['message' => 'Kebiasaan ini tidak dibagikan ke lingkaran ini.'], 404);
        }

        $circle->habits()->detach($habit);

        return response()->json(['message' => 'Kebiasaan berhasil berhenti dibagikan.']);
    }
}