<?php

namespace App\Http\Controllers\Api\Habits;

use App\Http\Controllers\Controller;
use App\Http\Requests\Habits\SaveHabitRequest;
use App\Http\Resources\HabitResource;
use Illuminate\Http\JsonResponse;

class UpdateHabitController extends Controller
{
    public function __invoke(SaveHabitRequest $request): JsonResponse
    {
        // Kebiasaan sudah dicari dan dicek kepemilikannya di SaveHabitRequest::authorize().
        $habit = $request->habit();
        $habit->update($request->habitData());

        return response()->json([
            'message' => 'Kebiasaan berhasil diperbarui.',
            'data' => new HabitResource($habit->refresh()),
        ]);
    }
}