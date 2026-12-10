<?php

namespace App\Http\Controllers\Api\Habits;

use App\Http\Controllers\Controller;
use App\Models\Habit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeleteHabitController extends Controller
{
    public function __invoke(Request $request, int $habit): JsonResponse
    {
        $habit = Habit::ownedBy($request->user())->findOrFail($habit);
        $habit->delete();

        return response()->json(['message' => 'Kebiasaan dan seluruh riwayatnya berhasil dihapus.']);
    }
}