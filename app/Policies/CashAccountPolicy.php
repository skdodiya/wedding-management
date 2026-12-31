<?php

namespace App\Policies;

use App\Models\CashAccount;
use App\Models\User;
use App\Policies\Concerns\ChecksFamilyAccess;

class CashAccountPolicy
{
    use ChecksFamilyAccess;

    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, CashAccount $cashAccount): bool
    {
        return $this->belongsToWedding($user, $cashAccount->wedding);
    }

    public function create(User $user): bool
    {
        return $this->canWrite($user);
    }

    public function update(User $user, CashAccount $cashAccount): bool
    {
        return $this->belongsToWedding($user, $cashAccount->wedding) && $this->canWrite($user);
    }

    public function delete(User $user, CashAccount $cashAccount): bool
    {
        return $this->belongsToWedding($user, $cashAccount->wedding) && $this->canDelete($user);
    }
}
