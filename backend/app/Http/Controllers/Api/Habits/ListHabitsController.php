<?php

namespace App\Http\Controllers\Api\Habits;

use App\Http\Controllers\Controller;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ListHabitsController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'archived'])],
        ]);

        $status = $validated['status'] ?? 'active';
        $query = Habit::ownedBy($request->user());

        $habits = $status === 'archived'
            ? $query->archived()->orderByDesc('archived_at')->get()
            : $query->active()->orderBy('id')->get();

        return HabitResource::collection($habits)->additional([
            'meta' => [
                'status' => $status,
                'total' => $habits->count(),
                'active_limit' => Habit::MAX_ACTIVE_PER_USER,
            ],
        ]);
    }
}