<?php

namespace App\Http\Controllers\Api\CheckIns;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckIns\SaveCheckInRequest;
use App\Http\Resources\CheckInResource;
use Illuminate\Http\JsonResponse;

class SaveCheckInController extends Controller
{
    public function __invoke(SaveCheckInRequest $request): JsonResponse
    {
        $habit = $request->habit();

        $checkIn = $habit->checkIns()->updateOrCreate(
            ['check_date' => $request->checkDate()],
            $request->checkInData(),
        );
        $checkIn->setRelation('habit', $habit);

        $created = $checkIn->wasRecentlyCreated;

        return response()->json([
            'message' => $created ? 'Check-in berhasil dicatat.' : 'Check-in berhasil diperbarui.',
            'data' => new CheckInResource($checkIn),
        ], $created ? 201 : 200);
    }
}