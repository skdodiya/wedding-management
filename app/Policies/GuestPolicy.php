<?php

namespace App\Policies;

use App\Models\Guest;
use App\Models\User;
use App\Policies\Concerns\ChecksFamilyAccess;

class GuestPolicy
{
    use ChecksFamilyAccess;

    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Guest $guest): bool
    {
        return $this->belongsToWedding($user, $guest->wedding);
    }

    public function create(User $user): bool
    {
        return $this->canWrite($user);
    }

    public function update(User $user, Guest $guest): bool
    {
        return $this->belongsToWedding($user, $guest->wedding) && $this->canWrite($user);
    }

    public function delete(User $user, Guest $guest): bool
    {
        return $this->belongsToWedding($user, $guest->wedding) && $this->canDelete($user);
    }
}
