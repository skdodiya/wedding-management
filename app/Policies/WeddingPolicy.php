<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wedding;
use App\Policies\Concerns\ChecksFamilyAccess;

class WeddingPolicy
{
    use ChecksFamilyAccess;

    public function view(User $user, Wedding $wedding): bool
    {
        return $this->belongsToWedding($user, $wedding);
    }

    public function update(User $user, Wedding $wedding): bool
    {
        return $this->belongsToWedding($user, $wedding) && $this->canWrite($user);
    }
}
