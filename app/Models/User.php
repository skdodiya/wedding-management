<?php

namespace App\Models;

use App\Enums\FamilyRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone', 'locale', 'is_active', 'current_family_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function families(): BelongsToMany
    {
        return $this->belongsToMany(Family::class)
            ->withPivot(['role', 'is_active', 'invited_by'])
            ->withTimestamps();
    }

    public function currentFamily(): BelongsTo
    {
        return $this->belongsTo(Family::class, 'current_family_id');
    }

    public function membership(?Family $family = null): ?object
    {
        $family ??= $this->currentFamily;

        if (! $family) {
            return null;
        }

        return $this->families()->where('families.id', $family->id)->first()?->pivot;
    }

    public function roleInFamily(?Family $family = null): ?FamilyRole
    {
        $membership = $this->membership($family);

        return $membership ? FamilyRole::from($membership->role) : null;
    }

    public function isActiveMember(?Family $family = null): bool
    {
        $membership = $this->membership($family);

        return (bool) ($this->is_active && $membership?->is_active);
    }

    public function wedding(): ?Wedding
    {
        return $this->currentFamily?->wedding;
    }
}
