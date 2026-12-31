<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;
use App\Policies\Concerns\ChecksFamilyAccess;

class ExpensePolicy
{
    use ChecksFamilyAccess;

    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Expense $expense): bool
    {
        return $this->belongsToWedding($user, $expense->wedding);
    }

    public function create(User $user): bool
    {
        return $this->canWrite($user);
    }

    public function update(User $user, Expense $expense): bool
    {
        return $this->belongsToWedding($user, $expense->wedding) && $this->canWrite($user);
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->belongsToWedding($user, $expense->wedding) && $this->canDelete($user);
    }
}
