<?php

namespace App\Core\Contracts\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;
    public function findByUsernameOrPhone(string $identifier): ?User;
    public function findByReferralCode(string $code): ?User;
    public function create(array $data): User;
    public function update(int $id, array $data): bool;
}
