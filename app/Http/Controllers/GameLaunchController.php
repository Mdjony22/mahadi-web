<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\GameLaunchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GameLaunchController extends Controller
{
    /**
     * Resolve a local DB Game record or safely synthesize/persist a Game for API-sourced items
     * without letting numeric API game_uids collide with unrelated DB primary keys.
     */
    private function resolveGameForLaunch(Request $request, $id): Game
    {
        $fromApi = $request->boolean('from_api');
        $requestedUid = trim((string) ($request->input('game_uid') ?: $id));
        $requestedName = trim((string) ($request->input('game_name') ?: $request->input('name') ?: ''));
        $brandId = $request->input('brand_id');
        $thumbnail = $request->input('thumbnail') ?: $request->input('logo');

        if ($fromApi) {
            $game = Game::where('game_uid', $requestedUid)
                ->orWhere('game_code', $requestedUid)
                ->first();
        } else {
            $byUid = Game::where('game_uid', $requestedUid)
                ->orWhere('game_code', $requestedUid)
                ->orWhere('slug', (string) $id)
                ->first();

            $byId = ctype_digit((string) $id) ? Game::find((int) $id) : null;

            // Prefer exact UID match if both exist and the caller provided a matching game_name or brand mismatch
            if ($byId && $byUid && $byId->id !== $byUid->id && $requestedName !== '') {
                $idNameMatches = strcasecmp(trim((string) $byId->name), $requestedName) === 0;
                $uidNameMatches = strcasecmp(trim((string) $byUid->name), $requestedName) === 0;
                $game = (!$idNameMatches && $uidNameMatches) ? $byUid : $byId;
            } else {
                $game = $byId ?? $byUid;
            }
        }

        if ($game) {
            return $game;
        }

        $gameName = $requestedName !== '' ? $requestedName : ('Game #' . $requestedUid);
        $fallbackCategoryId = \App\Models\GameCategory::where('is_active', true)->value('id')
            ?? \App\Models\GameCategory::value('id');

        if ($fallbackCategoryId) {
            try {
                return Game::firstOrCreate(
                    ['game_uid' => $requestedUid],
                    [
                        'game_category_id' => $fallbackCategoryId,
                        'name' => $gameName,
                        'slug' => \Illuminate\Support\Str::slug($gameName) . '-' . \Illuminate\Support\Str::slug($requestedUid ?: (string) $id),
                        'game_code' => $requestedUid,
                        'brand_id' => $brandId,
                        'thumbnail' => $thumbnail ?: 'images/game-placeholder.jpg',
                        'is_active' => true,
                    ]
                );
            } catch (\Throwable $e) {
                // Fall back to transient instance below if DB insert cannot satisfy constraints
            }
        }

        return new Game([
            'id' => is_numeric($id) ? (int) $id : 999999,
            'name' => $gameName,
            'game_code' => $requestedUid,
            'game_uid' => $requestedUid,
            'brand_id' => $brandId,
            'thumbnail' => $thumbnail,
            'is_active' => true,
        ]);
    }

    private function formatGameThumbnail(?string $thumb): ?string
    {
        $clean = trim((string) $thumb);
        if ($clean === '' || $clean === 'null' || $clean === 'undefined') {
            return null;
        }
        return str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')
            ? $clean
            : asset($clean);
    }

    private function resolveCanonicalBalance($user): float
    {
        $player = null;
        if ($user instanceof \App\Models\Player) {
            $player = \App\Models\Player::find($user->id);
        } elseif ($user) {
            $player = \App\Models\Player::where('id', $user->id)
                ->when(!empty($user->username), fn ($q) => $q->orWhere('username', $user->username))
                ->first();
        }

        if ($player && isset($player->balance)) {
            return (float) $player->balance;
        }

        return (float) ($user->balance ?? $user->wallet?->balance ?? 0.00);
    }

    /**
     * Launch a Game for the authenticated player.
     *
     * @param Request $request
     * @param int|string $id
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function launch(Request $request, $id)
    {
        // 1. Resolve Authenticated Player / User across guards
        $user = Auth::guard('player')->user() ?? Auth::user();

        if (!$user) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please login to your account to play this game.',
                    'require_login' => true,
                    'login_url' => route('login'),
                ], 401);
            }

            return redirect()->route('home')->with('error', 'Please login to play games.');
        }

        // 2. Resolve Game (from local DB or dynamic API reference)
        $game = $this->resolveGameForLaunch($request, $id);

        // 3. Delegate to secure backend launch service
        $result = GameLaunchService::launchGame($game, $user, $request);

        if (!$result['success']) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json($result, 400);
            }

            return redirect()->back()->with('error', $result['message']);
        }

        $is9Wicket = str_contains(strtolower($game->provider ?? ''), '9wicket') ||
                     str_contains(strtolower($game->name ?? ''), '9wicket') ||
                     strtoupper($game->game_code ?? '') === '9W' ||
                     strtoupper($game->game_uid ?? '') === '9W' ||
                     !empty($result['is_9wicket']);

        $result['is_9wicket'] = $is9Wicket;

        // Attach safe frontend UI metadata
        $result['game'] = array_merge($result['game'] ?? [], [
            'id' => $game->id,
            'name' => $game->name,
            'thumbnail' => $this->formatGameThumbnail($game->thumbnail),
            'brand_id' => $game->brand_id,
            'is_9wicket' => $is9Wicket,
        ]);
        $result['player_balance'] = $this->resolveCanonicalBalance($user);
        $result['currency'] = 'BDT';

        // 4. Return Launch Response
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result);
        }

        return redirect()->away($result['launchUrl']);
    }

    /**
     * Launch Game in Demo / Free-Trial mode.
     *
     * @param Request $request
     * @param int|string $id
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function demo(Request $request, $id)
    {
        $user = Auth::guard('player')->user() ?? Auth::user();
        $game = $this->resolveGameForLaunch($request, $id);

        $result = GameLaunchService::launchGame($game, $user, $request, true);

        if (!$result['success']) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json($result, 400);
            }
            return redirect()->back()->with('error', $result['message']);
        }

        // Attach safe frontend UI metadata
        $result['game'] = array_merge($result['game'] ?? [], [
            'id' => $game->id,
            'name' => $game->name,
            'thumbnail' => $this->formatGameThumbnail($game->thumbnail),
            'brand_id' => $game->brand_id,
        ]);
        $result['is_demo'] = true;
        $result['currency'] = 'BDT';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result);
        }

        return redirect()->away($result['launchUrl']);
    }
}
