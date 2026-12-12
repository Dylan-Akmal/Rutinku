<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Models\Circle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RemoveMemberController extends Controller
{
    public function __invoke(Request $request, int $circle, int $user): JsonResponse
    {
        $owner = $request->user();
        $circle = Circle::forMember($owner)->findOrFail($circle);

        if (! $circle->isOwnedBy($owner)) {
            return response()->json(['message' => 'Hanya pemilik lingkaran yang bisa melakukan ini.'], 403);
        }

        if ((int) $user === (int) $owner->id) {
            return response()->json(['message' => 'Pemilik tidak bisa mengeluarkan dirinya sendiri.'], 409);
        }

        $member = $circle->members()->whereKey($user)->first();

        if (! $member) {
            return response()->json(['message' => 'Anggota tidak ditemukan.'], 404);
        }

        DB::transaction(function () use ($circle, $member) {
            $circle->habits()->detach($member->habits()->pluck('id'));
            $circle->members()->detach($member->id);
        });

        return response()->json(['message' => 'Anggota berhasil dikeluarkan.']);
    }
}