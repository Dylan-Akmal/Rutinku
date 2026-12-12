<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Models\Circle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveCircleController extends Controller
{
    public function __invoke(Request $request, int $circle): JsonResponse
    {
        $user = $request->user();
        $circle = Circle::forMember($user)->findOrFail($circle);

        if ($circle->isOwnedBy($user)) {
            return response()->json([
                'message' => 'Pemilik tidak bisa keluar. Hapus lingkaran jika sudah tidak dipakai.',
            ], 409);
        }

        DB::transaction(function () use ($circle, $user) {
            // Kebiasaan yang dia bagikan ikut dilepas dari lingkaran ini (BR-CIR-08).
            $circle->habits()->detach($user->habits()->pluck('id'));
            $circle->members()->detach($user->id);
        });

        return response()->json(['message' => 'Kamu telah keluar dari lingkaran.']);
    }
}