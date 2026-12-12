<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Http\Resources\CircleResource;
use App\Models\Circle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreateCircleController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'between:3,50'],
        ]);

        $user = $request->user();

        if ($user->circles()->count() >= Circle::MAX_PER_USER) {
            return response()->json([
                'message' => 'Kamu sudah tergabung di '.Circle::MAX_PER_USER.' lingkaran. Keluar dari salah satunya terlebih dahulu.',
            ], 409);
        }

        $circle = DB::transaction(function () use ($user, $validated) {
            $circle = $user->ownedCircles()->create([
                'name' => $validated['name'],
                'invite_code' => Circle::generateInviteCode(),
            ]);
            $circle->members()->attach($user->id);

            return $circle;
        });

        return response()->json([
            'message' => 'Lingkaran berhasil dibuat.',
            'data' => new CircleResource($circle->loadCount('members')),
        ], 201);
    }
}