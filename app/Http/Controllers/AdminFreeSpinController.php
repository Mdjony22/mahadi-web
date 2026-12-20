<?php

namespace App\Http\Controllers;

use App\Models\FreeSpinReward;
use App\Models\PlayerFreeSpin;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminFreeSpinController extends Controller
{
    /**
     * Display Free Spin configuration dashboard, rewards list, and statistics.
     */
    public function index(Request $request)
    {
        $enabled = Setting::get('free_spin_enabled', '1');
        $popupDuration = Setting::get('free_spin_popup_duration', 90);
        $popupInterval = Setting::get('free_spin_popup_interval', 600);

        $rewards = FreeSpinReward::orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();

        $todayDhaka = now('Asia/Dhaka')->toDateString();

        $stats = [
            'total_spins' => PlayerFreeSpin::count(),
            'today_spins' => PlayerFreeSpin::where('spin_date', $todayDhaka)->count(),
            'total_balance_awarded' => PlayerFreeSpin::where('reward_type', 'balance')->where('status', 'completed')->sum('reward_amount'),
            'total_coupons_awarded' => PlayerFreeSpin::where('reward_type', 'coupon')->where('status', 'completed')->count(),
            'active_rewards_count' => FreeSpinReward::where('is_active', true)->count(),
        ];

        return view('admin.free-spin.index', compact('enabled', 'popupDuration', 'popupInterval', 'rewards', 'stats'));
    }

    /**
     * Update global Free Spin system settings.
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'free_spin_enabled' => 'nullable|in:0,1',
            'free_spin_popup_duration' => 'nullable|integer',
            'free_spin_popup_interval' => 'nullable|integer',
        ]);

        Setting::set('free_spin_enabled', $request->has('free_spin_enabled') ? '1' : '0');
        if ($request->filled('free_spin_popup_duration')) {
            Setting::set('free_spin_popup_duration', (int) $request->input('free_spin_popup_duration'));
        }
        if ($request->filled('free_spin_popup_interval')) {
            Setting::set('free_spin_popup_interval', (int) $request->input('free_spin_popup_interval'));
        }

        return redirect()->route('admin.free-spin.index')->with('success', 'Daily Free Spin settings updated successfully.');
    }

    /**
     * Store a newly created reward item.
     */
    public function storeReward(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'label' => 'required|string|max:100',
            'reward_type' => 'required|in:balance,coupon,empty',
            'amount' => 'required|numeric|min:0|max:100000',
            'probability_weight' => 'required|integer|min:1|max:1000',
            'bg_color' => 'nullable|string|max:30',
            'text_color' => 'nullable|string|max:30',
            'icon' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? (FreeSpinReward::max('sort_order') + 1);

        FreeSpinReward::create($validated);

        return redirect()->route('admin.free-spin.index')->with('success', 'Reward segment added successfully.');
    }

    /**
     * Update an existing reward item.
     */
    public function updateReward(Request $request, $id)
    {
        $reward = FreeSpinReward::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'label' => 'required|string|max:100',
            'reward_type' => 'required|in:balance,coupon,empty',
            'amount' => 'required|numeric|min:0|max:100000',
            'probability_weight' => 'required|integer|min:1|max:1000',
            'bg_color' => 'nullable|string|max:30',
            'text_color' => 'nullable|string|max:30',
            'icon' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $reward->update($validated);

        return redirect()->route('admin.free-spin.index')->with('success', "Reward '{$reward->label}' updated successfully.");
    }

    /**
     * Toggle active status of a reward.
     */
    public function toggleReward($id)
    {
        $reward = FreeSpinReward::findOrFail($id);
        $reward->is_active = !$reward->is_active;
        $reward->save();

        $status = $reward->is_active ? 'activated' : 'deactivated';
        return redirect()->route('admin.free-spin.index')->with('success', "Reward '{$reward->label}' {$status}.");
    }

    /**
     * Delete a reward item.
     */
    public function destroyReward($id)
    {
        $reward = FreeSpinReward::findOrFail($id);
        $label = $reward->label;
        $reward->delete();

        return redirect()->route('admin.free-spin.index')->with('success', "Reward '{$label}' deleted successfully.");
    }

    /**
     * View player spin logs and redemption history.
     */
    public function logs(Request $request)
    {
        $query = PlayerFreeSpin::with(['player', 'reward', 'voucher', 'transaction'])
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_id', 'like', "%{$search}%")
                  ->orWhereHas('player', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('date')) {
            $query->where('spin_date', $request->date);
        }

        if ($request->filled('reward_type')) {
            $query->where('reward_type', $request->reward_type);
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('admin.free-spin.logs', compact('logs'));
    }
}
