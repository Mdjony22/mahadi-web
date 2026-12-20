<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\Setting;
use App\Models\VipCashbackClaim;
use App\Services\VipCashbackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminCashbackController extends Controller
{
    protected VipCashbackService $cashbackService;

    public function __construct(VipCashbackService $cashbackService)
    {
        $this->cashbackService = $cashbackService;
    }

    /**
     * Display VIP Cashback Configuration and Claims List.
     */
    public function index(Request $request)
    {
        $settings = [
            'enabled' => $this->cashbackService->isEnabled(),
            'percentage' => $this->cashbackService->getCashbackPercentage(),
            'min_claim' => $this->cashbackService->getMinClaim(),
            'turnover_multiplier' => $this->cashbackService->getTurnoverMultiplier(),
        ];

        // Overall stats
        $stats = [
            'total_claims_count' => VipCashbackClaim::where('status', 'completed')->count(),
            'total_cashback_distributed' => (float) VipCashbackClaim::where('status', 'completed')->sum('claim_amount'),
            'total_bets_settled' => (float) VipCashbackClaim::where('status', 'completed')->sum('total_bet_amount'),
            'unique_players' => VipCashbackClaim::where('status', 'completed')->distinct('player_id')->count('player_id'),
        ];

        // Query claims with search & pagination
        $query = VipCashbackClaim::with(['player', 'transaction'])->latest();

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('claim_reference', 'like', "%{$s}%")
                  ->orWhereHas('player', function ($pq) use ($s) {
                      $pq->where('username', 'like', "%{$s}%")
                         ->orWhere('name', 'like', "%{$s}%")
                         ->orWhere('phone', 'like', "%{$s}%");
                  });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $claims = $query->paginate(20)->withQueryString();

        return view('admin.vip_cashback.index', compact('settings', 'stats', 'claims'));
    }

    /**
     * Update VIP Cashback System Settings.
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'vip_cashback_percentage' => 'required|numeric|min:0|max:50',
            'vip_cashback_min_claim' => 'nullable|numeric|min:0.01',
            'vip_cashback_turnover_multiplier' => 'nullable|numeric|min:0|max:100',
            'vip_cashback_enabled' => 'nullable',
        ]);

        $admin = Auth::guard('admin')->user() ?? Auth::user();

        $data = [
            'vip_cashback_enabled' => $request->has('vip_cashback_enabled') ? (bool) $request->vip_cashback_enabled : false,
            'vip_cashback_percentage' => $request->vip_cashback_percentage,
            'vip_cashback_min_claim' => $request->vip_cashback_min_claim ?? 1.00,
            'vip_cashback_turnover_multiplier' => $request->vip_cashback_turnover_multiplier ?? 1.0,
        ];

        $this->cashbackService->updateSettings(
            $data,
            $admin ? $admin->id : null,
            $admin ? ($admin->name ?? $admin->username ?? 'Admin') : 'Admin'
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'VIP Cashback configuration saved successfully.',
                'settings' => $data,
            ]);
        }

        return redirect()->route('admin.vip-cashback.index')
            ->with('toast_success', 'VIP Cashback configuration saved successfully.');
    }
}
