<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Habit extends Model
{
    use HasFactory;

    public const GOAL_CHECK = 'check';
    public const GOAL_COUNT = 'count';

    public const FREQ_DAILY = 'daily';
    public const FREQ_WEEKDAYS = 'weekdays';
    public const FREQ_TIMES_PER_WEEK = 'times_per_week';

    public const MAX_ACTIVE_PER_USER = 20;

    public const COLORS = [
        '#EF4444', // merah
        '#F97316', // oranye
        '#EAB308', // kuning
        '#22C55E', // hijau
        '#14B8A6', // toska
        '#0EA5E9', // biru langit
        '#6366F1', // nila
        '#EC4899', // merah muda
    ];

    protected $fillable = [
        'name',
        'emoji',
        'color',
        'goal_type',
        'target_count',
        'unit',
        'frequency_type',
        'days_of_week',
        'times_per_week',
        'reminder_time',
        'start_date',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'target_count' => 'integer',
            'days_of_week' => 'array',
            'times_per_week' => 'integer',
            'start_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function circles(): BelongsToMany
    {
        return $this->belongsToMany(Circle::class, 'circle_habits')
            ->withPivot('shared_at');
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isCountType(): bool
    {
        return $this->goal_type === self::GOAL_COUNT;
    }

    /**
     * Apakah kebiasaan terjadwal pada tanggal tersebut.
     * Untuk frekuensi mingguan, setiap hari boleh dipakai sehingga dianggap terjadwal.
     */
    public function isScheduledOn(CarbonInterface $date): bool
    {
        if ($date->copy()->startOfDay()->lt($this->start_date)) {
            return false;
        }

        if ($this->frequency_type === self::FREQ_WEEKDAYS) {
            return in_array($date->dayOfWeekIso, array_map('intval', $this->days_of_week ?? []), true);
        }

        return true;
    }
}