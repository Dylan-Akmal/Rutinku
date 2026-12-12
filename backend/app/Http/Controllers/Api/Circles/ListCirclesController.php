<?php

namespace App\Http\Controllers\Api\Circles;

use App\Http\Controllers\Controller;
use App\Http\Resources\CircleResource;
use App\Models\Circle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListCirclesController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $circles = $request->user()
            ->circles()
            ->withCount('members')
            ->orderBy('circles.id')
            ->get();

        return CircleResource::collection($circles)->additional([
            'meta' => ['max_circles' => Circle::MAX_PER_USER],
        ]);
    }
}