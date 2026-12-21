<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameCategory;
use App\Models\Setting;
use App\Models\AdminAuditLog;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminGameController extends Controller
{
    public function index(Request $request)
    {
        $query = Game::with('category');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('provider', 'like', "%{$search}%")
                  ->orWhere('game_code', 'like', "%{$search}%");
            });
        }

        $isHotFilter = $request->category_id === 'hot' || $request->get('filter') === 'hot';

        if ($isHotFilter) {
            $query->where('is_hot', true);
        } elseif ($request->filled('category_id')) {
            $query->where('game_category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->get('trashed') === '1') {
            $query->onlyTrashed();
        }

        // Hot Games sorting: strictly sort_order ASC, then id ASC
        if ($isHotFilter) {
            $games = $query->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->paginate($request->input('per_page', 50))->withQueryString();
        } elseif ($request->filled('category_id')) {
            $games = $query->orderBy('sort_order', 'asc')->orderBy('id', 'desc')->paginate(20)->withQueryString();
        } else {
            $games = $query->latest()->paginate(15)->withQueryString();
        }

        $categories = GameCategory::orderBy('name_en')->get();
        $providers = \App\Models\GameProvider::orderBy('name')->get();

        $apiConfig = \App\Services\SoftApiService::getConfig();
        $ggrWallet = \App\Services\SoftApiService::getGgrBalance();

        $stats = [
            'total' => Game::count(),
            'active' => Game::where('is_active', true)->count(),
            'inactive' => Game::where('is_active', false)->count(),
            'trashed' => Game::onlyTrashed()->count(),
            'hot' => Game::where('is_hot', true)->count(),
        ];

        return view('admin.games.index', compact('games', 'categories', 'providers', 'apiConfig', 'ggrWallet', 'stats', 'isHotFilter'));
    }

    public function store(Request $request)
    {
        if (!$request->filled('game_code') && $request->filled('code')) {
            $request->merge(['game_code' => $request->code]);
        }

        $request->validate([
            'game_category_id' => 'required|exists:game_categories,id',
            'name' => 'required|string|max:255',
            'game_code' => 'nullable|string|max:100',
            'thumbnail' => 'nullable|string|max:1000',
            'image_file' => 'nullable|image|max:4096',
            'provider' => 'nullable|string|max:100',
            'rtp' => 'nullable|numeric|min:0|max:100',
            'volatility' => 'nullable|string',
            'min_bet' => 'nullable|numeric|min:0',
            'max_bet' => 'nullable|numeric|min:0',
            'tags' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $name = trim($request->name);
        $provider = trim($request->provider ?? ((Setting::get('site_name') ?: config('app.name', 'Platform')) . ' Gaming'));
        $gameCode = $request->filled('game_code') 
            ? trim($request->game_code) 
            : strtoupper(Str::slug($name)) . '_' . rand(100, 999);

        // Security Check: Duplicate Game Prevention
        $duplicateGame = Game::withTrashed()
            ->where(function($q) use ($gameCode, $name, $provider) {
                $q->where('game_code', $gameCode)
                  ->orWhere('game_uid', $gameCode)
                  ->orWhere(function($sub) use ($name, $provider) {
                      $sub->where('name', $name)
                          ->where('provider', $provider);
                  });
            })
            ->first();

        if ($duplicateGame) {
            if ($duplicateGame->trashed()) {
                $duplicateGame->restore();
                return redirect()->back()->with('success', "গেমটি ('{$duplicateGame->name}', Code: {$duplicateGame->game_code}) ইতিপূর্বে ডিলিট করা ছিল, সিকিউরিটি সিস্টেম দ্বারা সফলভাবে পুনরুদ্ধার করা হয়েছে!");
            }
            return redirect()->back()->with('error', "নিরাপত্তা সতর্কতা: '{$duplicateGame->name}' (Code: {$duplicateGame->game_code}) গেমটি ইতিপূর্বে ডেটাবেসে যুক্ত রয়েছে! একই গেম দুইবার যুক্ত করা সম্ভব নয়।");
        }

        $thumbnail = $request->thumbnail;
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $filename = 'game_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/games');
            if (!file_exists($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $filename);
            $thumbnail = 'uploads/games/' . $filename;
        }

        if (empty($thumbnail)) {
            $thumbnail = 'https://images.unsplash.com/photo-1518609878373-06d740f60d8b?auto=format&fit=crop&w=600&q=80';
        }

        $game = Game::create([
            'game_category_id' => $request->game_category_id,
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::random(4),
            'game_code' => $gameCode,
            'game_uid' => $gameCode,
            'thumbnail' => $thumbnail,
            'provider' => $provider,
            'rtp' => $request->rtp ?? 96.50,
            'volatility' => $request->volatility ?? 'Medium',
            'min_bet' => $request->min_bet ?? 10.00,
            'max_bet' => $request->max_bet ?? 50000.00,
            'tags' => $request->tags,
            'sort_order' => $request->filled('sort_order') ? (int) $request->sort_order : 0,
            'is_hot' => $request->has('is_hot'),
            'is_featured' => $request->has('is_featured'),
            'is_trending' => $request->has('is_trending'),
            'is_popular' => $request->has('is_popular'),
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : true,
        ]);

        ActivityLog::log(
            'Game Created',
            "Admin created Game '{$game->name}' with Game Code '{$game->game_code}'.",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Game '{$game->name}' created successfully with code {$game->game_code}!");
    }

    public function update(Request $request, $id)
    {
        $game = Game::withTrashed()->findOrFail($id);

        // Support code or game_code interchangeably
        if (!$request->filled('game_code') && $request->filled('code')) {
            $request->merge(['game_code' => $request->code]);
        }
        if (!$request->filled('game_code')) {
            $fallbackCode = $game->game_code ?: $game->game_uid ?: ('GAME_' . $game->id);
            $request->merge(['game_code' => $fallbackCode]);
        }

        $request->validate([
            'game_category_id' => 'required|exists:game_categories,id',
            'name' => 'required|string|max:255',
            'game_code' => 'required|string|max:100',
            'thumbnail' => 'nullable|string|max:1000',
            'image_file' => 'nullable|image|max:4096',
            'provider' => 'nullable|string|max:100',
            'rtp' => 'nullable|numeric|min:0|max:100',
            'volatility' => 'nullable|string',
            'min_bet' => 'nullable|numeric|min:0',
            'max_bet' => 'nullable|numeric|min:0',
            'tags' => 'nullable|string',
        ], [
            'game_code.required' => 'Game Code is required.',
        ]);

        $name = trim($request->name);
        $gameCode = trim($request->game_code);
        $provider = trim($request->provider ?? $game->provider);

        // Security Check: Duplicate Game Prevention during update
        $existingDuplicate = Game::withTrashed()
            ->where('id', '!=', $game->id)
            ->where(function($q) use ($gameCode, $name, $provider) {
                $q->where('game_code', $gameCode)
                  ->orWhere('game_uid', $gameCode)
                  ->orWhere(function($sub) use ($name, $provider) {
                      $sub->where('name', $name)
                          ->where('provider', $provider);
                  });
            })
            ->first();

        if ($existingDuplicate) {
            return redirect()->back()->with('error', "নিরাপত্তা সতর্কতা: Game Code ({$gameCode}) অথবা গেম নাম '{$name}' অন্য একটি গেমে ইতিপূর্বে ব্যবহৃত হচ্ছে! ডুপ্লিকেট গেম তথ্য আপডেট করা যাবে না।");
        }

        $thumbnail = $game->thumbnail;
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $filename = 'game_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/games');
            if (!file_exists($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $filename);
            $thumbnail = 'uploads/games/' . $filename;
        } elseif ($request->filled('thumbnail')) {
            $thumbnail = $request->thumbnail;
        }

        $game->update([
            'game_category_id' => $request->game_category_id,
            'name' => $name,
            'game_code' => $gameCode,
            'game_uid' => $gameCode,
            'thumbnail' => $thumbnail,
            'provider' => $provider,
            'rtp' => $request->rtp ?? $game->rtp,
            'volatility' => $request->volatility ?? $game->volatility,
            'min_bet' => $request->min_bet ?? $game->min_bet,
            'max_bet' => $request->max_bet ?? $game->max_bet,
            'tags' => $request->tags,
            'sort_order' => $request->filled('sort_order') ? (int) $request->sort_order : $game->sort_order,
            'is_hot' => $request->has('is_hot'),
            'is_featured' => $request->has('is_featured'),
            'is_trending' => $request->has('is_trending'),
            'is_popular' => $request->has('is_popular'),
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : $game->is_active,
        ]);

        ActivityLog::log(
            'Game Updated',
            "Admin updated Game '{$game->name}'. Code: {$game->game_code}.",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Game '{$game->name}' updated successfully!");
    }

    public function toggleStatus($id)
    {
        $game = Game::findOrFail($id);
        $game->is_active = !$game->is_active;
        $game->save();

        ActivityLog::log(
            'Game Status Toggled',
            "Admin set Game '{$game->name}' status to " . ($game->is_active ? 'ACTIVE' : 'INACTIVE'),
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Game '{$game->name}' status updated to " . ($game->is_active ? 'Active' : 'Inactive'));
    }

    public function destroy($id)
    {
        $game = Game::withTrashed()->findOrFail($id);
        $gameName = $game->name;

        if ($game->trashed()) {
            $game->forceDelete();
            $msg = "Game '{$gameName}' permanently deleted!";
        } else {
            $game->delete();
            $msg = "Game '{$gameName}' moved to trash!";
        }

        ActivityLog::log(
            'Game Deleted',
            $msg,
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', $msg);
    }

    public function restore($id)
    {
        $game = Game::onlyTrashed()->findOrFail($id);
        $game->restore();

        return redirect()->back()->with('success', "Game '{$game->name}' restored successfully!");
    }

    /**
     * Update Game Provider API Configuration (Server-Side Secrets & Settings)
     */
    public function updateApiConfig(Request $request)
    {
        $request->validate([
            'api_url' => 'required|url|max:500',
            'api_token' => 'nullable|string|max:500',
            'api_secret' => 'nullable|string|max:500',
            'currency' => 'nullable|string|max:10',
            'api_enabled' => 'nullable|boolean',
            'mock_mode' => 'nullable|boolean',
            'home_url' => 'nullable|string|max:500',
        ]);

        // Blank secret/token fields preserve existing stored credentials
        $apiToken = $request->filled('api_token')
            ? trim((string) $request->api_token)
            : (Setting::get('game_provider_api_token') ?: \App\Services\SoftApiService::defaultToken());

        $apiSecret = $request->filled('api_secret')
            ? trim((string) $request->api_secret)
            : (Setting::get('game_provider_api_secret') ?: \App\Services\SoftApiService::defaultSecret());

        if ($apiSecret === '') {
            return redirect()->back()->with('error', 'Provider API Secret is required when no secret is currently saved.');
        }

        $homeUrlInput = trim((string) ($request->home_url ?? ''));
        $normalizedHomeUrl = $homeUrlInput !== ''
            ? \App\Services\SoftApiService::resolvePublicUrl($homeUrlInput, $request, '/')
            : '';

        Setting::set('game_provider_api_url', trim((string) $request->api_url));
        if ($apiToken !== '') {
            Setting::set('game_provider_api_token', $apiToken);
        }
        Setting::set('game_provider_api_secret', $apiSecret);
        Setting::set('game_provider_currency', strtoupper(trim($request->currency ?: 'BDT')));
        Setting::set('game_provider_api_enabled', $request->has('api_enabled') ? '1' : '0');
        Setting::set('game_provider_mock_mode', $request->has('mock_mode') ? '1' : '0');
        Setting::set('game_provider_home_url', $normalizedHomeUrl);

        ActivityLog::log(
            'Provider API Config Updated',
            "Admin updated Game Provider API configuration (URL: {$request->api_url}, Token Changed: " . ($request->filled('api_token') ? 'YES' : 'NO') . ", Secret Changed: " . ($request->filled('api_secret') ? 'YES' : 'NO') . ", Enabled: " . ($request->has('api_enabled') ? 'YES' : 'NO') . ").",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', 'Game Provider API configuration updated successfully!');
    }

    /**
     * Toggle Game Popular status.
     */
    public function togglePopular($id)
    {
        $game = Game::findOrFail($id);
        $game->is_popular = !$game->is_popular;
        $game->save();

        return redirect()->back()->with('success', "Game '{$game->name}' popular status updated to " . ($game->is_popular ? 'Popular' : 'Standard'));
    }

    /**
     * Toggle Game Hot status.
     */
    public function toggleHot(Request $request, $id)
    {
        $game = Game::withTrashed()->findOrFail($id);
        $game->is_hot = !$game->is_hot;

        // If making hot and sort_order is 0, give it next available serial
        if ($game->is_hot && $game->sort_order === 0) {
            $maxOrder = Game::where('is_hot', true)->max('sort_order') ?? 0;
            $game->sort_order = $maxOrder + 1;
        }

        $game->save();

        ActivityLog::log(
            'Game Hot Status Toggled',
            "Admin set Game '{$game->name}' Hot status to " . ($game->is_hot ? 'HOT' : 'STANDARD'),
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_hot' => (bool) $game->is_hot,
                'sort_order' => $game->sort_order,
                'message' => "Game '{$game->name}' " . ($game->is_hot ? 'marked as Hot Game!' : 'removed from Hot Games.')
            ]);
        }

        return redirect()->back()->with('success', "Game '{$game->name}' " . ($game->is_hot ? 'marked as Hot Game!' : 'removed from Hot Games.'));
    }

    /**
     * Update single game sort_order / position serial
     */
    public function updateSortOrder(Request $request, $id)
    {
        $request->validate([
            'sort_order' => 'required|integer|min:0',
        ]);

        $game = Game::withTrashed()->findOrFail($id);
        $oldOrder = $game->sort_order;
        $game->sort_order = (int) $request->sort_order;
        $game->save();

        ActivityLog::log(
            'Game Sort Order Updated',
            "Admin updated Game '{$game->name}' position from {$oldOrder} to {$game->sort_order}.",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Game '{$game->name}' position updated to #{$game->sort_order}!",
                'game_id' => $game->id,
                'sort_order' => $game->sort_order,
            ]);
        }

        return redirect()->back()->with('success', "Game '{$game->name}' position updated to #{$game->sort_order}!");
    }

    /**
     * Bulk update multiple game sort_orders / positions
     */
    public function bulkUpdateSortOrder(Request $request)
    {
        $request->validate([
            'orders' => 'required|array',
            'orders.*' => 'integer|min:0',
        ]);

        $orders = $request->input('orders', []);
        $updatedCount = 0;

        foreach ($orders as $gameId => $sortOrder) {
            $game = Game::withTrashed()->find($gameId);
            if ($game) {
                $game->sort_order = (int) $sortOrder;
                $game->save();
                $updatedCount++;
            }
        }

        ActivityLog::log(
            'Bulk Games Sort Order Updated',
            "Admin updated sort order for {$updatedCount} games.",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "সফলভাবে {$updatedCount}টি গেমের Position / Serial Number আপডেট করা হয়েছে!",
                'updated_count' => $updatedCount,
            ]);
        }

        return redirect()->back()->with('success', "সফলভাবে {$updatedCount}টি গেমের Position / Serial Number আপডেট করা হয়েছে!");
    }

    /**
     * Auto Sync Supported Providers from SoftAPI.
     */
    public function syncProviders(Request $request)
    {
        $result = \App\Services\SoftApiService::syncProviders();

        if ($result['success']) {
            ActivityLog::log(
                'Game Providers Synced',
                "Admin synced {$result['synced']} providers from SoftAPI.",
                'admin',
                Auth::id(),
                Auth::user()->name ?? 'Admin'
            );

            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message'] ?? 'Failed to sync providers from API.');
    }

    /**
     * Auto Sync Providers & Games from SoftAPI with optional Provider & Limit filters.
     */
    public function syncApiCatalog(Request $request)
    {
        @set_time_limit(300);
        $limit = (int) $request->input('limit', 0);
        $brandId = $request->filled('brand_id') ? (int) $request->brand_id : null;

        $result = \App\Services\SoftApiService::syncCatalog($limit, $brandId);

        if ($result['success']) {
            ActivityLog::log(
                'SoftAPI Catalog Synced',
                "Admin synced {$result['synced_count']} games from SoftAPI (Provider: " . ($brandId ?: 'All') . ", Limit: " . ($limit ?: 'All') . ").",
                'admin',
                Auth::id(),
                Auth::user()->name ?? 'Admin'
            );

            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message'] ?? 'Failed to sync catalog from API.');
    }

    /**
     * Bulk delete selected games.
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'game_ids' => 'required|array',
            'game_ids.*' => 'exists:games,id',
        ]);

        $gameIds = $request->game_ids;
        $count = count($gameIds);

        Game::withTrashed()->whereIn('id', $gameIds)->forceDelete();

        ActivityLog::log(
            'Games Bulk Deleted',
            "Admin bulk deleted {$count} games.",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Successfully deleted {$count} selected games!");
    }

    /**
     * Search games live from SoftAPI for single game import.
     */
    public function searchApiGames(Request $request)
    {
        try {
            $query = trim($request->input('query', ''));
            $brandId = $request->filled('brand_id') ? (int) $request->brand_id : null;

            $res = \App\Services\SoftApiService::fetchGames($brandId, 0, 0, false);

            if (!$res['success'] || empty($res['games'])) {
                return response()->json([
                    'success' => false,
                    'games' => [],
                    'message' => $res['message'] ?? 'No games returned from API for this provider.'
                ]);
            }

            // Map existing active games by code, uid, and name+provider composite key
            $existingGames = Game::all(['name', 'provider', 'game_code', 'game_uid']);
            $existingMap = [];

            foreach ($existingGames as $eg) {
                if ($eg->game_code) $existingMap[strtolower($eg->game_code)] = true;
                if ($eg->game_uid) $existingMap[strtolower($eg->game_uid)] = true;
                $nameKey = strtolower(trim($eg->name)) . '___' . strtolower(trim($eg->provider));
                $existingMap[$nameKey] = true;
            }

            $allGames = $res['games'];
            $filtered = [];

            foreach ($allGames as $g) {
                $name = $g['name'] ?? '';
                $code = (string) ($g['game_uid'] ?? ($g['game_id'] ?? ''));
                $provName = $g['provider'] ?? 'SoftAPI';

                if ($query === '' || str_contains(strtolower($name), strtolower($query)) || str_contains(strtolower($code), strtolower($query))) {
                    $codeLower = strtolower($code);
                    $nameProvKey = strtolower(trim($name)) . '___' . strtolower(trim($provName));
                    $isDuplicate = isset($existingMap[$codeLower]) || isset($existingMap[$nameProvKey]);

                    $filtered[] = [
                        'game_uid' => $code,
                        'name' => $name,
                        'provider' => $provName,
                        'brand_id' => $g['brand_id'] ?? $brandId,
                        'category' => $g['category'] ?? 'Slot',
                        'logo' => $g['logo'] ?? '',
                        'already_added' => $isDuplicate,
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'games' => $filtered,
                'count' => count($filtered),
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("searchApiGames Error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'games' => [],
                'message' => 'Search error: ' . \App\Support\SafeError::message($e),
            ], 500);
        }
    }

    /**
     * Add single API game with auto-populated metadata and duplicate security check.
     */
    public function addApiGame(Request $request)
    {
        try {
            if (!$request->filled('game_uid') && $request->filled('code')) {
                $request->merge(['game_uid' => $request->code]);
            } elseif (!$request->filled('game_uid') && $request->filled('game_code')) {
                $request->merge(['game_uid' => $request->game_code]);
            }

            $request->validate([
                'game_uid' => 'required|string|max:100',
                'name' => 'required|string|max:255',
                'game_category_id' => 'required|exists:game_categories,id',
                'provider' => 'nullable|string|max:100',
                'thumbnail' => 'nullable|string|max:1000',
                'brand_id' => 'nullable|string|max:50',
            ]);

            $gameUid = trim($request->game_uid);
            $gameName = trim($request->name);
            $provider = trim($request->provider ?: 'SoftAPI');

            // Duplicate Security Check: Block adding if already active in database
            $existingActive = Game::where(function($q) use ($gameUid, $gameName, $provider) {
                $q->where('game_code', $gameUid)
                  ->orWhere('game_uid', $gameUid)
                  ->orWhere(function($sub) use ($gameName, $provider) {
                      $sub->where('name', $gameName)
                          ->where('provider', $provider);
                  });
            })->first();

            if ($existingActive) {
                return response()->json([
                    'success' => false,
                    'already_exists' => true,
                    'message' => "নিরাপত্তা সতর্কতা: গেমটি ('{$existingActive->name}') ইতিপূর্বে ডেটাবেসে যুক্ত করা রয়েছে!",
                    'game' => $existingActive,
                ], 200);
            }

            // Restore if soft-deleted
            $trashedGame = Game::onlyTrashed()
                ->where(function($q) use ($gameUid, $gameName, $provider) {
                    $q->where('game_code', $gameUid)
                      ->orWhere('game_uid', $gameUid)
                      ->orWhere(function($sub) use ($gameName, $provider) {
                          $sub->where('name', $gameName)
                              ->where('provider', $provider);
                      });
                })->first();

            $rawThumbnail = trim((string) $request->input('thumbnail', ''));
            $thumbnail = (!empty($rawThumbnail) && $rawThumbnail !== 'null' && $rawThumbnail !== 'undefined') 
                ? $rawThumbnail 
                : asset('images/game-placeholder.jpg');

            $gameData = [
                'game_category_id' => $request->game_category_id,
                'name' => $request->name,
                'game_code' => $gameUid,
                'game_uid' => $gameUid,
                'provider' => $request->provider ?: 'SoftAPI',
                'brand_id' => $request->brand_id ?: null,
                'thumbnail' => $thumbnail,
                'is_active' => true,
            ];

            if ($trashedGame) {
                $trashedGame->restore();
                $trashedGame->update($gameData);
                $game = $trashedGame;
            } else {
                $gameData['slug'] = Str::slug($request->name) . '-' . $gameUid;
                $game = Game::create($gameData);
            }

            ActivityLog::log(
                'API Game Added',
                "Admin imported API Game '{$game->name}' (Code: {$game->game_code})",
                'admin',
                Auth::id(),
                Auth::user()->name ?? 'Admin'
            );

            return response()->json([
                'success' => true,
                'message' => "গেমটি '{$game->name}' সফলভাবে যুক্ত করা হয়েছে!",
                'game' => $game,
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => implode(', ', $ve->validator->errors()->all()),
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("addApiGame Error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error adding game: ' . \App\Support\SafeError::message($e),
            ], 500);
        }
    }
}
