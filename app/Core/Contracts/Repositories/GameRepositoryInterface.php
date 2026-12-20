<?php

namespace App\Core\Contracts\Repositories;

use App\Models\Game;
use Illuminate\Database\Eloquent\Collection;

interface GameRepositoryInterface
{
    public function getActiveGamesByCategory(int $categoryId): Collection;
    public function getHotGames(): Collection;
    public function createGame(array $data): Game;
}
