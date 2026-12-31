<?php

namespace App\Policies;

use App\Models\InvitationTemplate;
use App\Models\User;
use App\Policies\Concerns\ChecksFamilyAccess;

class InvitationTemplatePolicy
{
    use ChecksFamilyAccess;

    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, InvitationTemplate $template): bool
    {
        return $this->belongsToWedding($user, $template->wedding);
    }

    public function create(User $user): bool
    {
        return $this->canWrite($user);
    }

    public function update(User $user, InvitationTemplate $template): bool
    {
        return $this->belongsToWedding($user, $template->wedding) && $this->canWrite($user);
    }

    public function delete(User $user, InvitationTemplate $template): bool
    {
        return $this->belongsToWedding($user, $template->wedding) && $this->canDelete($user);
    }
}
