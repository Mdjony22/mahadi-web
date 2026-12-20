<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Models\VoucherClaim;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminVoucherController extends Controller
{
    /**
     * Display a listing of all promo vouchers with filters and statistics.
     */
    public function index(Request $request)
    {
        $query = Voucher::withCount('claims')->latest();

        // Status Filter
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->active();
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($request->status === 'expired') {
                $query->where(function ($q) {
                    $q->where(function ($ex) {
                        $ex->whereNotNull('expires_at')->where('expires_at', '<=', now());
                    })->orWhere(function ($lim) {
                        $lim->where('max_claims', '>', 0)->whereColumn('claims_count', '>=', 'max_claims');
                    });
                });
            }
        }

        // Search Filter
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('code', 'like', "%{$s}%")
                  ->orWhere('title', 'like', "%{$s}%");
            });
        }

        $vouchers = $query->paginate(15)->withQueryString();

        // Statistics
        $stats = [
            'total_vouchers' => Voucher::count(),
            'active_vouchers' => Voucher::active()->count(),
            'total_claims' => VoucherClaim::count(),
            'total_disbursed' => VoucherClaim::sum('amount') ?? 0.00,
        ];

        // Recent Claims Log (for the audit tab)
        $recentClaims = VoucherClaim::with(['voucher', 'user'])
            ->latest()
            ->take(20)
            ->get();

        return view('admin.vouchers.index', compact('vouchers', 'stats', 'recentClaims'));
    }

    /**
     * Store a newly created promo voucher in storage.
     */
    public function store(Request $request)
    {
        if (!$request->filled('code')) {
            $request->merge(['code' => 'LAK' . strtoupper(\Illuminate\Support\Str::random(6))]);
        }

        $request->validate([
            'code' => 'required|string|max:50|unique:vouchers,code',
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1|max:100000',
            'min_turnover' => 'nullable|numeric|min:0',
            'max_claims' => 'required|integer|min:1',
            'expires_at' => 'nullable|date',
            'is_active' => 'nullable|boolean',
        ]);

        $code = strtoupper(trim(preg_replace('/\s+/', '', $request->code)));

        $voucher = Voucher::create([
            'code' => $code,
            'title' => trim($request->title),
            'amount' => $request->amount,
            'min_turnover' => $request->min_turnover ?? 0.00,
            'max_claims' => $request->max_claims,
            'claims_count' => 0,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : true,
            'expires_at' => $request->expires_at ? date('Y-m-d H:i:s', strtotime($request->expires_at)) : null,
        ]);

        // Audit Trail
        ActivityLog::log(
            'voucher_created',
            "Created promo voucher '{$voucher->code}' with amount ৳{$voucher->amount}",
            'admin',
            Auth::id(),
            Auth::user()?->name,
            $request->ip()
        );

        return redirect()->route('admin.vouchers.index')->with('success', "Promo voucher '{$voucher->code}' created successfully!");
    }

    /**
     * Update the specified promo voucher in storage.
     */
    public function update(Request $request, $id)
    {
        $voucher = Voucher::findOrFail($id);

        if (!$request->filled('code')) {
            $request->merge(['code' => $voucher->code]);
        }

        $request->validate([
            'code' => 'required|string|max:50|unique:vouchers,code,' . $voucher->id,
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1|max:100000',
            'min_turnover' => 'nullable|numeric|min:0',
            'max_claims' => 'required|integer|min:1',
            'expires_at' => 'nullable|date',
            'is_active' => 'nullable|boolean',
        ]);

        $code = strtoupper(trim(preg_replace('/\s+/', '', $request->code)));

        $voucher->update([
            'code' => $code,
            'title' => trim($request->title),
            'amount' => $request->amount,
            'min_turnover' => $request->min_turnover ?? 0.00,
            'max_claims' => $request->max_claims,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : false,
            'expires_at' => $request->expires_at ? date('Y-m-d H:i:s', strtotime($request->expires_at)) : null,
        ]);

        // Audit Trail
        ActivityLog::log(
            'voucher_updated',
            "Updated promo voucher #{$voucher->id} ({$voucher->code})",
            'admin',
            Auth::id(),
            Auth::user()?->name,
            $request->ip()
        );

        return redirect()->route('admin.vouchers.index')->with('success', "Promo voucher '{$voucher->code}' updated successfully!");
    }

    /**
     * Toggle the active status of a promo voucher.
     */
    public function toggleStatus(Request $request, $id)
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->is_active = !$voucher->is_active;
        $voucher->save();

        $statusStr = $voucher->is_active ? 'activated' : 'deactivated';

        ActivityLog::log(
            'voucher_status_toggled',
            "Promo voucher '{$voucher->code}' was {$statusStr}",
            'admin',
            Auth::id(),
            Auth::user()?->name,
            $request->ip()
        );

        return redirect()->back()->with('success', "Promo voucher '{$voucher->code}' {$statusStr} successfully!");
    }

    /**
     * Remove the specified promo voucher from storage.
     */
    public function destroy(Request $request, $id)
    {
        $voucher = Voucher::findOrFail($id);
        $code = $voucher->code;

        $voucher->delete();

        ActivityLog::log(
            'voucher_deleted',
            "Deleted promo voucher '{$code}' (ID: {$id})",
            'admin',
            Auth::id(),
            Auth::user()?->name,
            $request->ip()
        );

        return redirect()->route('admin.vouchers.index')->with('success', "Promo voucher '{$code}' deleted successfully!");
    }

    /**
     * Display a paginated listing of all voucher claims for auditing.
     */
    public function claims(Request $request)
    {
        $query = VoucherClaim::with(['voucher', 'user'])->latest();

        if ($request->filled('voucher_id')) {
            $query->where('voucher_id', $request->voucher_id);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->whereHas('user', function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('username', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            })->orWhereHas('voucher', function ($q) use ($s) {
                $q->where('code', 'like', "%{$s}%");
            });
        }

        $claims = $query->paginate(20)->withQueryString();

        return view('admin.vouchers.claims', compact('claims'));
    }
}
