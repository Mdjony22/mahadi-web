<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\PlayerGameFavorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoriteGameController extends Controller
{
    /**
     * Toggle Favorite status for a game for the authenticated player.
     */
    public function toggle(Request $request, $id)
    {
        $user = Auth::guard('player')->user() ?? Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'require_login' => true,
                'message' => 'Please login to save your favorite games.',
            ], 401);
        }

        $game = is_numeric($id)
            ? (Game::find($id) ?? Game::where('game_uid', (string) $id)->orWhere('game_code', (string) $id)->first())
            : Game::where('slug', $id)->orWhere('game_uid', $id)->orWhere('game_code', $id)->first();

        if (!$game) {
            return response()->json([
                'success' => false,
                'message' => 'Game not found.',
            ], 404);
        }

        $fav = PlayerGameFavorite::where('user_id', $user->id)
            ->where('game_id', $game->id)
            ->first();

        if ($fav) {
            $fav->delete();
            $isFavorite = false;
            $message = 'Removed from favorites.';
        } else {
            PlayerGameFavorite::create([
                'user_id' => $user->id,
                'game_id' => $game->id,
            ]);
            $isFavorite = true;
            $message = 'Added to favorites ⭐';
        }

        $favCount = PlayerGameFavorite::where('user_id', $user->id)->count();

        return response()->json([
            'success' => true,
            'is_favorite' => $isFavorite,
            'favorite_count' => $favCount,
            'game_id' => $game->id,
            'message' => $message,
        ]);
    }

    /**
     * Get list of favorite game IDs for the authenticated player.
     */
    public function getFavorites(Request $request)
    {
        $user = Auth::guard('player')->user() ?? Auth::user();

        if (!$user) {
            return response()->json([
                'success' => true,
                'favorites' => [],
            ]);
        }

        $favoriteIds = PlayerGameFavorite::where('user_id', $user->id)->pluck('game_id')->toArray();

        return response()->json([
            'success' => true,
            'favorites' => $favoriteIds,
        ]);
    }
}
