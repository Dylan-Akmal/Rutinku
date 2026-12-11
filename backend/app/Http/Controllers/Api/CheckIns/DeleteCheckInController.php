<?php

namespace App\Http\Controllers\Api\CheckIns;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckIns\CheckInDateRequest;
use Illuminate\Http\JsonResponse;

class DeleteCheckInController extends Controller
{
    public function __invoke(CheckInDateRequest $request): JsonResponse
    {
        $deleted = $request->habit()
            ->checkIns()
            ->where('check_date', $request->checkDate())
            ->delete();

        if ($deleted === 0) {
            return response()->json(['message' => 'Belum ada check-in pada tanggal ini.'], 404);
        }

        return response()->json(['message' => 'Check-in berhasil dibatalkan.']);
    }
}