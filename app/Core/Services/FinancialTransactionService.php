<?php

namespace App\Core\Services;

use App\Core\Contracts\Services\FinancialTransactionServiceInterface;
use App\Core\Contracts\Repositories\WalletRepositoryInterface;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class FinancialTransactionService implements FinancialTransactionServiceInterface
{
    public function __construct(
        protected WalletRepositoryInterface $walletRepository
    ) {}

    public function deposit(User $user, float $amount, string $description, ?string $referenceId = null): Transaction
    {
        return DB::transaction(function () use ($user, $amount, $description, $referenceId) {
            $this->walletRepository->incrementBalance($user->id, $amount);
            $user->refresh();

            return Transaction::create([
                'user_id' => $user->id,
                'type' => 'deposit',
                'amount' => $amount,
                'balance_after' => $user->wallet->balance,
                'description' => $description,
                'reference_id' => $referenceId,
                'status' => 'completed',
            ]);
        });
    }

    public function withdraw(User $user, float $amount, string $description, ?string $referenceId = null): Transaction
    {
        return DB::transaction(function () use ($user, $amount, $description, $referenceId) {
            $success = $this->walletRepository->decrementBalance($user->id, $amount);
            if (!$success) {
                throw new \Exception('Insufficient wallet balance.');
            }
            $user->refresh();

            return Transaction::create([
                'user_id' => $user->id,
                'type' => 'withdrawal',
                'amount' => $amount,
                'balance_after' => $user->wallet->balance,
                'description' => $description,
                'reference_id' => $referenceId,
                'status' => 'completed',
            ]);
        });
    }
}
