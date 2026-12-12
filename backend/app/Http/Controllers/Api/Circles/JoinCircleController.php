<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Http\Resources\CircleResource;
use App\Models\Circle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JoinCircleController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        if (is_string($request->input('invite_code'))) {
            $request->merge(['invite_code' => strtoupper(trim($request->input('invite_code')))]);
        }

        $validated = $request->validate([
            'invite_code' => ['required', 'string', 'size:'.Circle::CODE_LENGTH],
        ]);

        $user = $request->user();

        // Baris lingkaran dikunci agar dua orang yang bergabung bersamaan tidak melewati batas anggota.
        return DB::transaction(function () use ($user, $validated, $request) {
            $circle = Circle::where('invite_code', $validated['invite_code'])->lockForUpdate()->first();

            if (! $circle) {
                return response()->json(['message' => 'Kode undangan tidak ditemukan.'], 404);
            }

            if ($circle->hasMember($user)) {
                return response()->json(['message' => 'Kamu sudah menjadi anggota lingkaran ini.'], 409);
            }

            if ($circle->members()->count() >= Circle::MAX_MEMBERS) {
                return response()->json([
                    'message' => 'Lingkaran ini sudah penuh. Maksimal '.Circle::MAX_MEMBERS.' anggota.',
                ], 409);
            }

            if ($user->circles()->count() >= Circle::MAX_PER_USER) {
                return response()->json([
                    'message' => 'Kamu sudah tergabung di '.Circle::MAX_PER_USER.' lingkaran. Keluar dari salah satunya terlebih dahulu.',
                ], 409);
            }

            $circle->members()->attach($user->id);

            return response()->json([
                'message' => 'Berhasil bergabung ke lingkaran '.$circle->name.'.',
                'data' => (new CircleResource($circle->loadCount('members')))->resolve($request),
            ]);
        });
    }
}