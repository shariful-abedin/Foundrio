<?php

namespace App\Policies;

use App\Models\FinancialTransaction;
use App\Models\User;

/**
 * Company finances are confidential: only super administrators may see or
 * change the ledger.
 */
class FinancialTransactionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can void (soft delete) the model.
     */
    public function delete(User $user, FinancialTransaction $financialTransaction): bool
    {
        return $user->isSuperAdmin();
    }
}
