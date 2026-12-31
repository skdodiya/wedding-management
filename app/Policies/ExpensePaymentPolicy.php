<?php

namespace App\Policies;

use App\Models\ExpensePayment;
use App\Models\User;
use App\Policies\Concerns\ChecksFamilyAccess;

class ExpensePaymentPolicy
{
    use ChecksFamilyAccess;

    public function create(User $user): bool
    {
        return $this->canWrite($user);
    }

    public function update(User $user, ExpensePayment $payment): bool
    {
        return $this->belongsToWedding($user, $payment->expense->wedding) && $this->canWrite($user);
    }

    public function reverse(User $user, ExpensePayment $payment): bool
    {
        return $this->belongsToWedding($user, $payment->expense->wedding) && $this->canDelete($user);
    }
}
