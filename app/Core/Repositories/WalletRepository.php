<?php

namespace App\Core\Repositories;

use App\Core\Contracts\Repositories\WalletRepositoryInterface;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class WalletRepository implements WalletRepositoryInterface
{
    public function findByUserId(int $userId): ?Wallet
    {
        return Wallet::where('user_id', $userId)->first();
    }

    public function incrementBalance(int $userId, float $amount): bool
    {
        return DB::transaction(function () use ($userId, $amount) {
            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->first();
            if ($wallet) {
                $wallet->increment('balance', $amount);
                return true;
            }
            return false;
        });
    }

    public function decrementBalance(int $userId, float $amount): bool
    {
        return DB::transaction(function () use ($userId, $amount) {
            $wallet = Wallet::where('user_id', $userId)->lockForUpdate()->first();
            if ($wallet && $wallet->balance >= $amount) {
                $wallet->decrement('balance', $amount);
                return true;
            }
            return false;
        });
    }
}
