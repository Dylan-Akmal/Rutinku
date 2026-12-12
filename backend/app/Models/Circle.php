<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Circle extends Model
{
    use HasFactory;

    public const MAX_MEMBERS = 10;
    public const MAX_PER_USER = 5;
    public const CODE_LENGTH = 8;

    // Tanpa 0, O, 1, I, L agar kode tidak mudah tertukar saat diketik.
    public const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected $fillable = [
        'name',
        'invite_code',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'circle_members')
            ->withPivot('joined_at');
    }

    public function habits(): BelongsToMany
    {
        return $this->belongsToMany(Habit::class, 'circle_habits')
            ->withPivot('shared_at');
    }

    /**
     * Hanya lingkaran tempat user menjadi anggota. Selain itu dianggap tidak ada (404).
     */
    public function scopeForMember(Builder $query, User $user): Builder
    {
        return $query->whereHas('members', fn (Builder $members) => $members->whereKey($user->id));
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->owner_id === (int) $user->id;
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    public static function generateInviteCode(): string
    {
        $alphabet = self::CODE_ALPHABET;
        $max = strlen($alphabet) - 1;

        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= $alphabet[random_int(0, $max)];
            }
        } while (static::where('invite_code', $code)->exists());

        return $code;
    }
}