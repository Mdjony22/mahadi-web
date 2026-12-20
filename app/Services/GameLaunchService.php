<?php

namespace App\Services;

use App\Models\Game;
use App\Models\Setting;
use App\Models\BetRecord;
use App\Models\ActivityLog;
use App\Models\Player;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GameLaunchService
{
    /**
     * Launch a Game securely through backend-to-backend Provider API communication.
     *
     * @param Game $game
     * @param Player|User $player
     * @param Request|null $request
     * @return array
     */
    public static function launchGame(Game $game, $player, ?Request $request = null, bool $demo = false): array
    {
        return SoftApiService::launch($game, $player, $request, $demo);
    }
}
