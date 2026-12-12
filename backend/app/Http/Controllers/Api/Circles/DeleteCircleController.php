<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Models\Circle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeleteCircleController extends Controller
{
    public function __invoke(Request $request, int $circle): JsonResponse
    {
        $user = $request->user();
        $circle = Circle::forMember($user)->findOrFail($circle);

        if (! $circle->isOwnedBy($user)) {
            return response()->json(['message' => 'Hanya pemilik lingkaran yang bisa melakukan ini.'], 403);
        }

        // Anggota dan kebiasaan yang dibagikan ikut terhapus lewat cascade. Kebiasaannya sendiri tetap ada.
        $circle->delete();

        return response()->json(['message' => 'Lingkaran berhasil dihapus.']);
    }
}