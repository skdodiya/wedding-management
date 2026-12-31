<?php

namespace App\Policies\Concerns;

use App\Enums\FamilyRole;
use App\Models\User;
use App\Models\Wedding;

trait ChecksFamilyAccess
{
    protected function memberRole(User $user): ?FamilyRole
    {
        if (! $user->is_active || ! $user->current_family_id) {
            return null;
        }

        return $user->roleInFamily();
    }

    protected function belongsToWedding(User $user, Wedding $wedding): bool
    {
        return $user->isActiveMember() && (int) $user->current_family_id === (int) $wedding->family_id;
    }

    protected function canView(User $user): bool
    {
        return $this->memberRole($user) !== null && $user->isActiveMember();
    }

    protected function canWrite(User $user): bool
    {
        return $this->memberRole($user)?->canWrite() === true && $user->isActiveMember();
    }

    protected function canDelete(User $user): bool
    {
        return $this->memberRole($user)?->canDelete() === true && $user->isActiveMember();
    }

    protected function canManageFamily(User $user): bool
    {
        return $this->memberRole($user)?->canManageFamily() === true && $user->isActiveMember();
    }
}
