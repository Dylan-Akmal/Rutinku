<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Http\Resources\CircleResource;
use App\Models\Circle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegenerateInviteCodeController extends Controller
{
    public function __invoke(Request $request, int $circle): JsonResponse
    {
        $user = $request->user();
        $circle = Circle::forMember($user)->findOrFail($circle);

        if (! $circle->isOwnedBy($user)) {
            return response()->json(['message' => 'Hanya pemilik lingkaran yang bisa melakukan ini.'], 403);
        }

        $circle->update(['invite_code' => Circle::generateInviteCode()]);

        return response()->json([
            'message' => 'Kode undangan baru berhasil dibuat. Kode lama tidak berlaku lagi.',
            'data' => new CircleResource($circle->loadCount('members')),
        ]);
    }
}