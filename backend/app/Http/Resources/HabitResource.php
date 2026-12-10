<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HabitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'emoji' => $this->emoji,
            'color' => $this->color,
            'goal_type' => $this->goal_type,
            'target_count' => $this->target_count,
            'unit' => $this->unit,
            'frequency_type' => $this->frequency_type,
            'days_of_week' => $this->days_of_week,
            'times_per_week' => $this->times_per_week,
            'reminder_time' => $this->reminder_time ? substr($this->reminder_time, 0, 5) : null,
            'start_date' => $this->start_date->toDateString(),
            'is_archived' => $this->isArchived(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}