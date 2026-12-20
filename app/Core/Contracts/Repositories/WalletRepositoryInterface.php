<?php

namespace App\Core\Contracts\Repositories;

use App\Models\Wallet;

interface WalletRepositoryInterface
{
    public function findByUserId(int $userId): ?Wallet;
    public function incrementBalance(int $userId, float $amount): bool;
    public function decrementBalance(int $userId, float $amount): bool;
}
