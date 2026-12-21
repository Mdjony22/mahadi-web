<?php

namespace App\Http\Controllers;

use App\Models\Slider;
use App\Models\Announcement;
use App\Models\GameCategory;
use App\Models\Game;
use App\Models\GameProvider;
use App\Models\PlayerGameFavorite;
use App\Models\Banner;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // Global referral tracking parameter capture
        if ($request->has('ref') || $request->has('referral') || $request->has('referral_code') || $request->has('code') || $request->has('r')) {
            $refVal = trim($request->query('ref') ?? $request->query('referral') ?? $request->query('referral_code') ?? $request->query('code') ?? $request->query('r'));
            if (!empty($refVal)) {
                session(['user_ref' => $refVal, 'affiliate_ref' => $refVal]);
            }
        }

        $locale = session('locale', 'bn');
        $user = Auth::guard('player')->user() ?? Auth::user();

        // 1-5. Cache static homepage catalog data for fast initial rendering
        $siteData = \Illuminate\Support\Facades\Cache::remember('home_site_catalog_v2', 300, function () {
            $sliders = Slider::where('is_active', true)->orderBy('sort_order', 'asc')->get();
            $announcements = Announcement::where('is_active', true)->orderBy('id', 'desc')->get();

            $gameColumns = ['id', 'game_category_id', 'brand_id', 'name', 'thumbnail', 'game_code', 'is_hot', 'is_popular', 'is_featured', 'sort_order'];

            $categories = GameCategory::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->with([
                    'games' => function ($q) use ($gameColumns) {
                        $q->where('is_active', true)
                          ->whereNotNull('game_code')
                          ->where('game_code', '!=', '')
                          ->select($gameColumns)
                          ->orderBy('is_hot', 'desc')
                          ->orderBy('sort_order', 'asc')
                          ->orderBy('id', 'desc');
                    }
                ])
                ->get();

            $featuredGames = Game::where('is_active', true)
                ->whereNotNull('game_code')
                ->where('game_code', '!=', '')
                ->where(function($q) {
                    $q->where('is_hot', true)->orWhere('is_featured', true);
                })
                ->select($gameColumns)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            if ($featuredGames->count() < 4) {
                $extraGames = Game::where('is_active', true)
                    ->whereNotNull('game_code')
                    ->where('game_code', '!=', '')
                    ->whereNotIn('id', $featuredGames->pluck('id'))
                    ->select($gameColumns)
                    ->orderBy('sort_order', 'asc')
                    ->orderBy('id', 'asc')
                    ->take(8)
                    ->get();
                $featuredGames = $featuredGames->concat($extraGames);
            }

            $popularGames = Game::where('is_active', true)
                ->whereNotNull('game_code')
                ->where('game_code', '!=', '')
                ->where(function($q) {
                    $q->where('is_popular', true)->orWhere('is_trending', true)->orWhere('is_hot', true);
                })
                ->select($gameColumns)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'desc')
                ->get();

            if ($popularGames->isEmpty()) {
                $popularGames = Game::where('is_active', true)
                    ->whereNotNull('game_code')
                    ->where('game_code', '!=', '')
                    ->select($gameColumns)
                    ->get();
            }

            $providers = GameProvider::where('is_active', true)
                ->where('currency_supported', true)
                ->orderBy('sort_order', 'asc')
                ->get();

            if ($providers->isEmpty()) {
                $providers = GameProvider::where('is_active', true)->orderBy('sort_order', 'asc')->get();
            }

            $sidebarBanners = Banner::where('type', 'sidebar')->where('is_active', true)->orderBy('sort_order', 'asc')->get();
            $footerSliders = Banner::where('type', 'footer_slider')->where('is_active', true)->orderBy('sort_order', 'asc')->get();
            $referralBanner = Banner::where('type', 'referral')->where('is_active', true)->first();

            return compact(
                'sliders',
                'announcements',
                'categories',
                'featuredGames',
                'popularGames',
                'providers',
                'sidebarBanners',
                'footerSliders',
                'referralBanner'
            );
        });

        $sliders = $siteData['sliders'];
        $announcements = $siteData['announcements'];
        $announcement = $announcements->first();
        $categories = $siteData['categories'];
        $featuredGames = $siteData['featuredGames'];
        $popularGames = $siteData['popularGames'];
        $providers = $siteData['providers'];
        $sidebarBanners = $siteData['sidebarBanners'];
        $footerSliders = $siteData['footerSliders'];
        $referralBanner = $siteData['referralBanner'];

        // Player-specific Favorites Collection
        $favoriteIds = [];
        $favoriteGames = collect();
        if ($user) {
            $favoriteIds = PlayerGameFavorite::where('user_id', $user->id)->pluck('game_id')->toArray();
            if (!empty($favoriteIds)) {
                $favoriteGames = Game::where('is_active', true)
                    ->whereNotNull('game_code')
                    ->where('game_code', '!=', '')
                    ->whereIn('id', $favoriteIds)
                    ->select('id', 'game_category_id', 'brand_id', 'name', 'thumbnail', 'game_code', 'is_hot', 'is_popular', 'is_featured', 'sort_order')
                    ->take(16)
                    ->get();
            }
        }

        // Fallback for recommended shelf if no favorites marked yet
        if ($favoriteGames->isEmpty()) {
            $favoriteGames = Game::where('is_active', true)
                ->whereNotNull('game_code')
                ->where('game_code', '!=', '')
                ->select('id', 'game_category_id', 'brand_id', 'name', 'thumbnail', 'game_code', 'is_hot', 'is_popular', 'is_featured', 'sort_order')
                ->orderBy('sort_order', 'asc')
                ->latest()
                ->take(10)
                ->get();
        }
        
        $downloadUrl = Setting::get('app_download_url', '#');
        $liveSupportUrl = Setting::get('live_support_url', 'https://t.me/your_live_support_link');
        $companyTitle = Setting::get("company_title_{$locale}", Setting::get('company_title_bn'));
        $companyDesc = Setting::get("company_desc_{$locale}", Setting::get('company_desc_bn'));

        return view('home', compact(
            'locale',
            'sliders',
            'announcement',
            'announcements',
            'categories',
            'featuredGames',
            'favoriteGames',
            'favoriteIds',
            'popularGames',
            'providers',
            'sidebarBanners',
            'footerSliders',
            'referralBanner',
            'downloadUrl',
            'liveSupportUrl',
            'companyTitle',
            'companyDesc'
        ));
    }

    public function changeLanguage(Request $request, string $lang)
    {
        if (in_array($lang, ['bn', 'en'])) {
            session(['locale' => $lang]);
        }
        return redirect()->back();
    }

    /**
     * Fetch games dynamically from external API based on Category + Provider filters,
     * with clean local DB fallback if the upstream provider API is unreachable or rate-limited.
     */
    public function fetchApiGames(Request $request)
    {
        $rawBrand = $request->input('brand_id', $request->input('vendor'));
        $brandId = (!empty($rawBrand) && $rawBrand !== 'all') ? (int) $rawBrand : null;

        $rawCategory = $request->input('category_key', $request->input('category'));
        $categoryKey = (!empty($rawCategory) && $rawCategory !== 'all') ? strtolower(trim((string) $rawCategory)) : null;

        $sort = strtolower(trim((string) $request->input('sort', 'latest')));
        if ($request->has('limit')) {
            $limit = max(0, (int) $request->input('limit', 0));
        } elseif ($request->has('page')) {
            $limit = 100;
        } else {
            $limit = 0;
        }
        $page = max(1, (int) $request->input('page', 1));
        $offset = ($limit > 0 && $request->has('page') && $page > 1)
            ? ($page - 1) * $limit
            : max(0, (int) $request->input('offset', 0));

        $apiRes = \App\Services\SoftApiService::fetchGames($brandId, $limit, $offset, false);

        if (!$apiRes['success']) {
            $fallbackQuery = \App\Models\Game::where('is_active', true)
                ->with('category:id,key');

            if ($brandId !== null) {
                $fallbackQuery->where('brand_id', (string) $brandId);
            } elseif ($categoryKey && $categoryKey !== 'hot') {
                $fallbackQuery->whereHas('category', fn ($q) => $q->where('key', $categoryKey));
            } elseif ($categoryKey === 'hot') {
                $fallbackQuery->where('is_hot', true);
            }

            if ($sort === 'az') {
                $fallbackQuery->orderBy('name', 'asc');
            } else {
                $fallbackQuery->orderBy('sort_order', 'asc')->orderByDesc('id');
            }

            $totalLocal = (clone $fallbackQuery)->count();
            $localRows = $limit > 0
                ? $fallbackQuery->skip($offset)->take($limit)->get()
                : $fallbackQuery->get();

            if ($localRows->isNotEmpty()) {
                $localGames = $localRows->map(function ($g) {
                    $img = trim((string) ($g->thumbnail ?? ''));
                    if ($img === '' || $img === 'null' || $img === 'undefined') {
                        $img = '/images/game-placeholder.jpg';
                    }
                    return [
                        'id' => $g->id,
                        'game_id' => $g->game_uid ?: $g->game_code ?: $g->id,
                        'game_uid' => (string) ($g->game_uid ?: $g->game_code ?: $g->id),
                        'name' => $g->name,
                        'brand_id' => $g->brand_id,
                        'provider' => $g->provider ?? '',
                        'category' => $g->category?->key ?? '',
                        'logo' => $img,
                        'thumbnail' => $img,
                        'is_hot' => (bool) $g->is_hot,
                    ];
                })->values()->all();

                return response()->json([
                    'success'      => true,
                    'fallback'     => true,
                    'count'        => count($localGames),
                    'total'        => $totalLocal,
                    'limit'        => $limit,
                    'offset'       => $offset,
                    'has_more'     => $limit > 0 && ($offset + $limit) < $totalLocal,
                    'next_offset'  => $limit > 0 ? ($offset + $limit) : $totalLocal,
                    'category_key' => $categoryKey ?: 'all',
                    'brand_id'     => $brandId ?: 'all',
                    'games'        => $localGames,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $apiRes['message'] ?? 'Failed to fetch games from API',
                'games'   => [],
                'count'   => 0,
                'total'   => 0,
            ], 503);
        }

        $allGames = $apiRes['games'] ?? [];
        $totalApiCount = (int)($apiRes['total'] ?? count($allGames));
        $filteredGames = [];

        foreach ($allGames as $game) {
            $gameCat = strtolower(trim($game['category'] ?? ''));
            $gameName = strtolower(trim($game['name'] ?? ''));
            $gameBrand = (string)($game['brand_id'] ?? '');

            // 1. Provider (brand_id) Filter
            if ($brandId !== null && (int)$gameBrand !== (int)$brandId) {
                continue;
            }

            // 2. Category Filter (Only applied when NO specific provider is selected)
            if ($brandId === null && $categoryKey && $categoryKey !== 'hot' && $categoryKey !== 'all') {
                $matchesCategory = false;

                if ($gameCat === $categoryKey) {
                    $matchesCategory = true;
                } elseif ($categoryKey === 'crash') {
                    $matchesCategory = str_contains($gameCat, 'crash') || str_contains($gameCat, 'aviator') || str_contains($gameCat, 'turbo') || str_contains($gameName, 'crash') || str_contains($gameName, 'aviator') || str_contains($gameName, 'jetx');
                } elseif ($categoryKey === 'slots' || $categoryKey === 'slot') {
                    $matchesCategory = str_contains($gameCat, 'slot') || str_contains($gameCat, 'spin');
                } elseif ($categoryKey === 'casino' || $categoryKey === 'live') {
                    $matchesCategory = str_contains($gameCat, 'casino') || str_contains($gameCat, 'live') || str_contains($gameCat, 'dealer') || str_contains($gameCat, 'baccarat') || str_contains($gameCat, 'roulette');
                } elseif ($categoryKey === 'table') {
                    $matchesCategory = str_contains($gameCat, 'table') || str_contains($gameCat, 'card') || str_contains($gameCat, 'poker') || str_contains($gameCat, 'dice') || str_contains($gameCat, 'ludo');
                } elseif ($categoryKey === 'fishing' || $categoryKey === 'fish') {
                    $matchesCategory = str_contains($gameCat, 'fish') || str_contains($gameCat, 'hunter') || str_contains($gameCat, 'ocean');
                } elseif ($categoryKey === 'arcade') {
                    $matchesCategory = str_contains($gameCat, 'arcade') || str_contains($gameCat, 'mini') || str_contains($gameCat, 'casual');
                } elseif ($categoryKey === 'sports' || $categoryKey === 'sport') {
                    $matchesCategory = str_contains($gameCat, 'sport') || str_contains($gameCat, 'sbo') || str_contains($gameCat, 'cmd');
                } elseif ($categoryKey === 'lottery') {
                    $matchesCategory = str_contains($gameCat, 'lottery') || str_contains($gameCat, 'keno') || str_contains($gameCat, 'bingo');
                } else {
                    $matchesCategory = str_contains($gameCat, $categoryKey);
                }

                if (!$matchesCategory) {
                    continue;
                }
            }

            // Preserve all API games; fall back cleanly when logo is absent
            $gameImg = trim((string)($game['logo'] ?? $game['thumbnail'] ?? ''));
            if ($gameImg === '' || $gameImg === 'null' || $gameImg === 'undefined') {
                $gameImg = '/images/game-placeholder.jpg';
            }

            $filteredGames[] = [
                'game_id'   => $game['game_id'] ?? $game['game_uid'] ?? null,
                'game_uid'  => (string)($game['game_uid'] ?? $game['game_id'] ?? ''),
                'name'      => $game['name'] ?? 'Game',
                'brand_id'  => $game['brand_id'] ?? null,
                'provider'  => $game['provider'] ?? '',
                'category'  => $game['category'] ?? '',
                'logo'      => $gameImg,
                'thumbnail' => $gameImg,
                'is_hot'    => !empty($game['is_hot']) || !empty($game['hot']),
            ];
        }

        if ($sort === 'az') {
            usort($filteredGames, fn ($a, $b) => strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? '')));
        }

        $hasMore = $limit > 0 && ($offset + $limit) < $totalApiCount;

        return response()->json([
            'success'      => true,
            'count'        => count($filteredGames),
            'total'        => $totalApiCount,
            'limit'        => $limit,
            'offset'       => $offset,
            'has_more'     => $hasMore,
            'next_offset'  => $limit > 0 ? ($offset + $limit) : $totalApiCount,
            'category_key' => $categoryKey ?: 'all',
            'brand_id'     => $brandId ?: 'all',
            'games'        => array_values($filteredGames),
        ]);
    }

    /**
     * Mobile APK Application Download
     */
    public function downloadApp()
    {
        $appUrl = Setting::get('app_download_url');

        $apkSlug = \Illuminate\Support\Str::slug((string) (\App\Models\Setting::get('site_name') ?: config('app.name', 'app'))) ?: 'app';
        $localApkPaths = [
            public_path("downloads/{$apkSlug}.apk"),
            public_path('downloads/app.apk'),
            public_path("apk/{$apkSlug}-user.apk"),
            public_path("{$apkSlug}.apk"),
            public_path('app.apk'),
        ];

        foreach ($localApkPaths as $path) {
            if (file_exists($path)) {
                return response()->download($path, $apkSlug . '-app.apk', [
                    'Content-Type' => 'application/vnd.android.package-archive',
                ]);
            }
        }

        if (!empty($appUrl) && $appUrl !== '#' && filter_var($appUrl, FILTER_VALIDATE_URL)) {
            return redirect()->away($appUrl);
        }

        return redirect()->route('home')->with('info', 'অ্যাপ ফাইল ডাউনলোড লিংক প্রস্তুত হচ্ছে, অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।');
    }
}

