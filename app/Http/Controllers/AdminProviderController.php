<?php

namespace App\Http\Controllers;

use App\Models\GameProvider;
use App\Models\GameCategory;
use App\Models\ActivityLog;
use App\Models\AdminAuditLog;
use App\Services\SoftApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminProviderController extends Controller
{
    /**
     * Display a listing of game providers.
     */
    public function index(Request $request)
    {
        $query = GameProvider::withCount('games');

        // Search by name or brand_id
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('brand_id', 'like', "%{$search}%");
            });
        }

        // Filter by status (active / inactive)
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        // Filter by currency support
        if ($request->filled('currency_supported')) {
            $query->where('currency_supported', $request->currency_supported === '1');
        }

        $providers = $query->orderBy('sort_order', 'asc')->paginate(20)->withQueryString();
        $categories = GameCategory::where('is_active', true)->orderBy('name_en')->get();

        $stats = [
            'total' => GameProvider::count(),
            'active' => GameProvider::where('is_active', true)->count(),
            'inactive' => GameProvider::where('is_active', false)->count(),
            'currency_supported' => GameProvider::where('currency_supported', true)->count(),
        ];

        return view('admin.providers.index', compact('providers', 'categories', 'stats'));
    }

    /**
     * Store a newly created provider.
     */
    public function store(Request $request)
    {
        $request->validate([
            'brand_id' => 'required|string|max:100|unique:game_providers,brand_id',
            'name' => 'required|string|max:255',
            'logo' => 'nullable|string|max:1000',
            'logo_file' => 'nullable|image|max:4096',
            'game_count' => 'nullable|integer|min:0',
            'sort_order' => 'nullable|integer|min:0',
            'currency_supported' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $logoPath = $request->logo;
        if ($request->hasFile('logo_file')) {
            $file = $request->file('logo_file');
            $filename = 'provider_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/providers');
            if (!file_exists($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $filename);
            $logoPath = 'uploads/providers/' . $filename;
        }

        $currencySupported = $request->has('currency_supported') 
            ? filter_var($request->input('currency_supported'), FILTER_VALIDATE_BOOLEAN)
            : true;
        $isActive = $request->has('is_active') 
            ? filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN)
            : true;

        $provider = GameProvider::create([
            'brand_id' => trim($request->brand_id),
            'name' => trim($request->name),
            'logo' => $logoPath,
            'game_count' => (int)($request->game_count ?? 0),
            'currency_supported' => $currencySupported,
            'sort_order' => (int)($request->sort_order ?? 0),
            'is_active' => $isActive,
        ]);

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'CREATE_PROVIDER',
            'ip_address' => $request->ip(),
            'details' => json_encode(['provider_id' => $provider->id, 'brand_id' => $provider->brand_id, 'name' => $provider->name]),
        ]);

        ActivityLog::log(
            'Provider Created',
            "Admin created provider '{$provider->name}' (Brand ID: {$provider->brand_id}).",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Provider '{$provider->name}' created successfully!");
    }

    /**
     * Update an existing provider.
     */
    public function update(Request $request, $id)
    {
        $provider = GameProvider::findOrFail($id);

        $request->validate([
            'brand_id' => 'required|string|max:100|unique:game_providers,brand_id,' . $provider->id,
            'name' => 'required|string|max:255',
            'logo' => 'nullable|string|max:1000',
            'logo_file' => 'nullable|image|max:4096',
            'game_count' => 'nullable|integer|min:0',
            'sort_order' => 'nullable|integer|min:0',
            'currency_supported' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $logoPath = $provider->logo;
        if ($request->hasFile('logo_file')) {
            $file = $request->file('logo_file');
            $filename = 'provider_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/providers');
            if (!file_exists($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $filename);
            $logoPath = 'uploads/providers/' . $filename;
        } elseif ($request->filled('logo')) {
            $logoPath = trim($request->logo);
        }

        $currencySupported = $request->has('currency_supported') 
            ? filter_var($request->input('currency_supported'), FILTER_VALIDATE_BOOLEAN)
            : $provider->currency_supported;
        $isActive = $request->has('is_active') 
            ? filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN)
            : $provider->is_active;

        $provider->update([
            'brand_id' => trim($request->brand_id),
            'name' => trim($request->name),
            'logo' => $logoPath,
            'game_count' => (int)($request->game_count ?? $provider->game_count),
            'currency_supported' => $currencySupported,
            'sort_order' => (int)($request->sort_order ?? $provider->sort_order),
            'is_active' => $isActive,
        ]);

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'UPDATE_PROVIDER',
            'ip_address' => $request->ip(),
            'details' => json_encode(['provider_id' => $provider->id, 'brand_id' => $provider->brand_id, 'name' => $provider->name]),
        ]);

        ActivityLog::log(
            'Provider Updated',
            "Admin updated provider '{$provider->name}' (Brand ID: {$provider->brand_id}).",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Provider '{$provider->name}' updated successfully!");
    }

    /**
     * Toggle provider active status.
     */
    public function toggleStatus($id)
    {
        $provider = GameProvider::findOrFail($id);
        $provider->is_active = !$provider->is_active;
        $provider->save();

        ActivityLog::log(
            'Provider Status Toggled',
            "Admin toggled provider '{$provider->name}' status to " . ($provider->is_active ? 'Active' : 'Inactive') . ".",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Provider '{$provider->name}' is now " . ($provider->is_active ? 'Active' : 'Inactive'));
    }

    /**
     * Toggle currency supported status.
     */
    public function toggleCurrency($id)
    {
        $provider = GameProvider::findOrFail($id);
        $provider->currency_supported = !$provider->currency_supported;
        $provider->save();

        return redirect()->back()->with('success', "Provider '{$provider->name}' currency support updated!");
    }

    /**
     * Sync providers from SoftAPI.
     */
    public function syncFromApi(Request $request)
    {
        $result = SoftApiService::syncProviders();

        if ($result['success']) {
            ActivityLog::log(
                'SoftAPI Providers Synced',
                "Admin synced {$result['synced']} game providers from SoftAPI.",
                'admin',
                Auth::id(),
                Auth::user()->name ?? 'Admin'
            );

            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message'] ?? 'Failed to sync providers from API.');
    }

    /**
     * Delete a provider.
     */
    public function destroy($id)
    {
        $provider = GameProvider::findOrFail($id);
        $name = $provider->name;
        $provider->delete();

        ActivityLog::log(
            'Provider Deleted',
            "Admin deleted provider '{$name}'.",
            'admin',
            Auth::id(),
            Auth::user()->name ?? 'Admin'
        );

        return redirect()->back()->with('success', "Provider '{$name}' deleted successfully!");
    }
}
