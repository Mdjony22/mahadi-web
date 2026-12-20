<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Core\Contracts\Repositories\UserRepositoryInterface;
use App\Core\Repositories\UserRepository;
use App\Core\Contracts\Repositories\WalletRepositoryInterface;
use App\Core\Repositories\WalletRepository;
use App\Core\Contracts\Services\FinancialTransactionServiceInterface;
use App\Core\Services\FinancialTransactionService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(WalletRepositoryInterface::class, WalletRepository::class);
        $this->app->bind(FinancialTransactionServiceInterface::class, FinancialTransactionService::class);
    }

    public function boot(): void
    {
        date_default_timezone_set(config('app.timezone', 'Asia/Dhaka'));
    }
}
