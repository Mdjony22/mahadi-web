<?php

namespace App\Http\Controllers;

use App\Models\GameCategory;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = GameCategory::withCount('games');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function($q) use ($search) {
                $q->where('name_bn', 'like', "%{$search}%")
                  ->orWhere('name_en', 'like', "%{$search}%")
                  ->orWhere('key', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->get('trashed') === '1') {
            $query->onlyTrashed();
        }

        $categories = $query->orderBy('sort_order', 'asc')->paginate(15);

        $stats = [
            'total' => GameCategory::count(),
            'active' => GameCategory::where('is_active', true)->count(),
            'inactive' => GameCategory::where('is_active', false)->count(),
            'trashed' => GameCategory::onlyTrashed()->count(),
        ];

        return view('admin.categories.index', compact('categories', 'stats'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name_bn' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
            'key' => 'required|string|max:100|unique:game_categories,key',
            'icon' => 'nullable|string',
            'image' => 'nullable|string',
            'image_file' => 'nullable|image|max:5120',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
        ]);

        $imagePath = $request->image;
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $filename = 'cat_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/categories');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file->move($dest, $filename);
            $imagePath = 'uploads/categories/' . $filename;
        }

        $category = GameCategory::create([
            'name_bn' => $request->name_bn,
            'name_en' => $request->name_en,
            'key' => Str::slug($request->key),
            'seo_slug' => Str::slug($request->name_en),
            'icon' => $request->icon ?? '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>',
            'image' => $imagePath,
            'description' => $request->description,
            'sort_order' => $request->sort_order ?? 0,
            'display_mode' => in_array($request->display_mode, ['games', 'providers']) ? $request->display_mode : 'games',
            'is_active' => true,
        ]);

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'CREATE_CATEGORY',
            'ip_address' => $request->ip(),
            'details' => json_encode(['category_id' => $category->id, 'name' => $category->name_en]),
        ]);

        return redirect()->back()->with('success', 'Category created successfully!');
    }

    public function update(Request $request, $id)
    {
        $category = GameCategory::withTrashed()->findOrFail($id);

        $request->validate([
            'name_bn' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
            'icon' => 'nullable|string',
            'image' => 'nullable|string',
            'image_file' => 'nullable|image|max:5120',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer',
            'display_mode' => 'nullable|in:games,providers',
        ]);

        $imagePath = $category->image;
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $filename = 'cat_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $dest = public_path('uploads/categories');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file->move($dest, $filename);
            $imagePath = 'uploads/categories/' . $filename;
        } elseif ($request->filled('image')) {
            $imagePath = $request->image;
        }

        $category->update([
            'name_bn' => $request->name_bn,
            'name_en' => $request->name_en,
            'icon' => $request->icon ?? $category->icon,
            'image' => $imagePath,
            'description' => $request->description,
            'sort_order' => $request->sort_order ?? $category->sort_order,
            'display_mode' => $request->display_mode ?? $category->display_mode,
        ]);

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'action' => 'UPDATE_CATEGORY',
            'ip_address' => $request->ip(),
            'details' => json_encode(['category_id' => $category->id, 'name' => $category->name_en]),
        ]);

        return redirect()->back()->with('success', 'Category updated successfully!');
    }

    public function toggleStatus($id)
    {
        $category = GameCategory::findOrFail($id);
        $category->is_active = !$category->is_active;
        $category->save();

        return redirect()->back()->with('success', 'Category status updated!');
    }

    public function destroy($id)
    {
        $category = GameCategory::withTrashed()->findOrFail($id);

        if ($category->trashed()) {
            $category->forceDelete();
            return redirect()->back()->with('success', 'Category permanently deleted!');
        }

        $category->delete();
        return redirect()->back()->with('success', 'Category moved to trash!');
    }

    public function restore($id)
    {
        $category = GameCategory::onlyTrashed()->findOrFail($id);
        $category->restore();

        return redirect()->back()->with('success', 'Category restored successfully!');
    }
}
