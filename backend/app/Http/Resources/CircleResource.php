<?php

namespace App\Http\Resources;

use App\Models\Circle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CircleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'invite_code' => $this->invite_code,
            'is_owner' => $this->isOwnedBy($request->user()),
            'member_count' => $this->members_count ?? $this->members()->count(),
            'max_members' => Circle::MAX_MEMBERS,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}