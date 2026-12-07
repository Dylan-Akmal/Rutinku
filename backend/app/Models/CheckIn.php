<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    use HasFactory;

    public const MAX_COUNT = 999;
    public const BACKFILL_DAYS = 2;

    protected $fillable = [
        'check_date',
        'count',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'check_date' => 'date',
            'count' => 'integer',
        ];
    }

    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }

    public function isCompleted(): bool
    {
        return $this->count >= $this->habit->target_count;
    }
}