<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Models\Circle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShareHabitController extends Controller
{
    public function __invoke(Request $request, int $circle): JsonResponse
    {
        $user = $request->user();
        $circle = Circle::forMember($user)->findOrFail($circle);

        // Hanya kebiasaan aktif milik sendiri yang boleh dibagikan (BR-CIR-07).
        $validated = $request->validate([
            'habit_id' => [
                'required',
                'integer',
                Rule::exists('habits', 'id')
                    ->where('user_id', $user->id)
                    ->whereNull('archived_at'),
            ],
        ]);

        if ($circle->habits()->whereKey($validated['habit_id'])->exists()) {
            return response()->json(['message' => 'Kebiasaan ini sudah dibagikan ke lingkaran ini.'], 409);
        }

        $circle->habits()->attach($validated['habit_id']);

        return response()->json(['message' => 'Kebiasaan berhasil dibagikan.'], 201);
    }
}