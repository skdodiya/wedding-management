<?php

namespace App\Policies;

use App\Models\Family;
use App\Models\User;
use App\Policies\Concerns\ChecksFamilyAccess;

class FamilyPolicy
{
    use ChecksFamilyAccess;

    public function view(User $user, Family $family): bool
    {
        return $this->canView($user) && (int) $user->current_family_id === (int) $family->id;
    }

    public function manage(User $user, Family $family): bool
    {
        return $this->canManageFamily($user) && (int) $user->current_family_id === (int) $family->id;
    }
}
