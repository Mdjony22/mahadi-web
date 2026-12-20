<?php

namespace App\Core\Contracts\Services;

use App\Models\User;
use App\Models\Transaction;

interface FinancialTransactionServiceInterface
{
    public function deposit(User $user, float $amount, string $description, ?string $referenceId = null): Transaction;
    public function withdraw(User $user, float $amount, string $description, ?string $referenceId = null): Transaction;
}
