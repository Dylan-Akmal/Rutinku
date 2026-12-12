<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Http\Resources\CircleResource;
use App\Models\Circle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RenameCircleController extends Controller
{
    public function __invoke(Request $request, int $circle): JsonResponse
    {
        $user = $request->user();
        $circle = Circle::forMember($user)->findOrFail($circle);

        if (! $circle->isOwnedBy($user)) {
            return response()->json(['message' => 'Hanya pemilik lingkaran yang bisa melakukan ini.'], 403);
        }

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'between:3,50'],
        ]);

        $circle->update(['name' => $validated['name']]);

        return response()->json([
            'message' => 'Nama lingkaran berhasil diubah.',
            'data' => new CircleResource($circle->loadCount('members')),
        ]);
    }
}