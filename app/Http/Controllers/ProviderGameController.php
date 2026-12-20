<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameCategory;
use App\Models\GameProvider;
use App\Models\PlayerGameFavorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProviderGameController extends Controller
{
    /**
     * Show Category and Provider Game Page.
     *
     * @param Request $request
     * @param string|null $categoryKey
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function index(Request $request, ?string $categoryKey = 'slots')
    {
        // 1. Resolve Category
        $category = GameCategory::where('key', $categoryKey)->orWhere('seo_slug', $categoryKey)->first();

        if (!$category) {
            $category = GameCategory::where('key', 'slots')->first() ?? GameCategory::first();
        }

        // All 9 ordered categories for top navigation (Cached for fast rendering)
        $categories = \Illuminate\Support\Facades\Cache::remember('active_game_categories_all', 600, function() {
            return GameCategory::where('is_active', true)->orderBy('sort_order', 'asc')->get();
        });

        // 2. Resolve Active Supported Providers (Cached)
        $providers = \Illuminate\Support\Facades\Cache::remember('active_game_providers_all', 600, function() {
            return GameProvider::where('is_active', true)
                ->where('currency_supported', true)
                ->orderBy('sort_order', 'asc')
                ->get();
        });

        // 3. Resolve Selected Provider
        $vendorParam = $request->get('vendor') ?? $request->get('provider') ?? $request->get('brand_id');
        $selectedProvider = null;

        if ($vendorParam && $vendorParam !== 'all') {
            $selectedProvider = GameProvider::where('brand_id', $vendorParam)
                ->orWhere('id', $vendorParam)
                ->orWhere('name', $vendorParam)
                ->first();
        }

        // 4. Resolve Sorting Mode & User Context
        $user = Auth::guard('player')->user() ?? Auth::user();
        $sort = strtolower($request->get('sort', 'latest'));
        if (!in_array($sort, ['latest', 'favorite', 'az'])) {
            $sort = 'latest';
        }

        // 5. Query all games directly from SoftAPI (no currency_supported or image exclusion filter)
        $brandId = $selectedProvider ? (int)$selectedProvider->brand_id : null;
        $categoryKey = $category ? strtolower($category->key) : null;
        $page = max(1, (int)$request->get('page', 1));
        $limit = 100;
        $offset = ($page - 1) * $limit;
        
        $apiRes = \App\Services\SoftApiService::fetchGames($brandId, $limit, $offset, false);
        $games = collect();
        $totalGames = 0;

        if ($apiRes['success'] && !empty($apiRes['games'])) {
            $totalGames = (int)($apiRes['total'] ?? count($apiRes['games']));
            foreach ($apiRes['games'] as $g) {
                $gBrand = (string)($g['brand_id'] ?? '');

                if ($brandId !== null && (int)$gBrand !== (int)$brandId) {
                    continue;
                }

                $gLogo = trim((string)($g['logo'] ?? $g['thumbnail'] ?? ''));
                if ($gLogo === '' || $gLogo === 'null' || $gLogo === 'undefined') {
                    $gLogo = '/images/game-placeholder.jpg';
                }

                $gameId = $g['game_id'] ?? $g['game_uid'] ?? null;
                $games->push((object)[
                    'id'        => $gameId,
                    'game_code' => (string)$gameId,
                    'game_uid'  => (string)$gameId,
                    'name'      => $g['name'] ?? 'Game',
                    'brand_id'  => $g['brand_id'] ?? null,
                    'provider'  => $g['provider'] ?? '',
                    'category'  => $g['category'] ?? '',
                    'thumbnail' => $gLogo,
                    'is_hot'    => !empty($g['is_hot']) || !empty($g['hot']),
                ]);
            }
        }

        // Authenticated player favorite IDs for sorting / initial render
        $favoriteIds = $user ? PlayerGameFavorite::where('user_id', $user->id)->pluck('game_id')->toArray() : [];

        // Apply sort selection (az, favorite, latest)
        if ($sort === 'az') {
            $games = $games->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
        } elseif ($sort === 'favorite' && !empty($favoriteIds)) {
            $games = $games->sortByDesc(fn($g) => in_array($g->id, $favoriteIds) ? 1 : 0)->values();
        }

        // Fallback to local DB if API fetch returned nothing
        if ($games->isEmpty() && $page === 1) {
            $gamesQuery = Game::where('is_active', true)
                ->whereNotNull('game_code')
                ->where('game_code', '!=', '');
            if ($selectedProvider) {
                $gamesQuery->where('brand_id', $selectedProvider->brand_id);
            }
            $games = $gamesQuery->get();
            $totalGames = $games->count();
        }

        $totalPages = $limit > 0 ? (int)ceil($totalGames / $limit) : 1;
        $hasMore = $page < $totalPages;

        // Authenticated player favorite IDs for initial render
        $favoriteIds = $user ? PlayerGameFavorite::where('user_id', $user->id)->pluck('game_id')->toArray() : [];
        $locale = session('locale', 'bn');

        return view('games.provider_page', compact(
            'locale',
            'category',
            'categories',
            'providers',
            'selectedProvider',
            'games',
            'sort',
            'favoriteIds',
            'page',
            'limit',
            'totalGames',
            'totalPages',
            'hasMore'
        ));
    }
}
