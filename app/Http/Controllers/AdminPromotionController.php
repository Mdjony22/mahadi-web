<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdminPromotionController extends Controller
{
    public function index(Request $request)
    {
        $query = Promotion::orderBy('sort_order', 'asc')->latest();

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('title_bn', 'like', "%{$s}%")
                  ->orWhere('title_en', 'like', "%{$s}%")
                  ->orWhere('desc_bn', 'like', "%{$s}%")
                  ->orWhere('desc_en', 'like', "%{$s}%");
            });
        }

        $promotions = $query->paginate(15);

        $counts = [
            'all' => Promotion::count(),
            'active' => Promotion::where('is_active', true)->count(),
            'inactive' => Promotion::where('is_active', false)->count(),
        ];

        return view('admin.promotions.index', compact('promotions', 'counts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title_bn' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'desc_bn' => 'nullable|string',
            'desc_en' => 'nullable|string',
            'button_text_bn' => 'nullable|string|max:100',
            'button_text_en' => 'nullable|string|max:100',
            'link_url' => 'nullable|string|max:255',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:4096',
            'banner_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $bannerUrl = $request->banner_url;

        if ($request->hasFile('banner_image')) {
            $file = $request->file('banner_image');
            $path = $file->store('promotions', 'public');
            $bannerUrl = '/storage/' . $path;
        }

        if (empty($bannerUrl)) {
            $bannerUrl = '/assets/images/promo-default.jpg';
        }

        $promotion = Promotion::create([
            'title_bn' => $request->title_bn,
            'title_en' => $request->title_en ?: $request->title_bn,
            'desc_bn' => $request->desc_bn,
            'desc_en' => $request->desc_en ?: $request->desc_bn,
            'button_text_bn' => $request->button_text_bn ?: 'অংশগ্রহণ করুন',
            'button_text_en' => $request->button_text_en ?: 'Join Now',
            'link_url' => $request->link_url ?: '/deposit',
            'banner_url' => $bannerUrl,
            'sort_order' => (int)($request->sort_order ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        ActivityLog::log('Promotion Created', "Admin created new promotion: {$promotion->title_en}", 'admin', Auth::guard('admin')->id(), Auth::guard('admin')->user()->name ?? 'Admin');

        \Illuminate\Support\Facades\Cache::forget('lak44_public_catalog_bootstrap_v2');

        return redirect()->back()->with('success', 'নতুন প্রমোশন সফলভাবে যুক্ত করা হয়েছে!');
    }

    public function update($id, Request $request)
    {
        $promotion = Promotion::findOrFail($id);

        $request->validate([
            'title_bn' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'desc_bn' => 'nullable|string',
            'desc_en' => 'nullable|string',
            'button_text_bn' => 'nullable|string|max:100',
            'button_text_en' => 'nullable|string|max:100',
            'link_url' => 'nullable|string|max:255',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:4096',
            'banner_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $bannerUrl = $promotion->banner_url;

        if ($request->hasFile('banner_image')) {
            $file = $request->file('banner_image');
            $path = $file->store('promotions', 'public');
            $bannerUrl = '/storage/' . $path;
        } elseif ($request->filled('banner_url')) {
            $bannerUrl = $request->banner_url;
        }

        $promotion->update([
            'title_bn' => $request->title_bn,
            'title_en' => $request->title_en ?: $request->title_bn,
            'desc_bn' => $request->desc_bn,
            'desc_en' => $request->desc_en ?: $request->desc_bn,
            'button_text_bn' => $request->button_text_bn ?: 'অংশগ্রহণ করুন',
            'button_text_en' => $request->button_text_en ?: 'Join Now',
            'link_url' => $request->link_url ?: '/deposit',
            'banner_url' => $bannerUrl,
            'sort_order' => (int)($request->sort_order ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::log('Promotion Updated', "Admin updated promotion: {$promotion->title_en}", 'admin', Auth::guard('admin')->id(), Auth::guard('admin')->user()->name ?? 'Admin');

        \Illuminate\Support\Facades\Cache::forget('lak44_public_catalog_bootstrap_v2');

        return redirect()->back()->with('success', 'প্রমোশন সফলভাবে হালনাগাদ করা হয়েছে!');
    }

    public function toggleStatus($id)
    {
        $promotion = Promotion::findOrFail($id);
        $promotion->is_active = !$promotion->is_active;
        $promotion->save();

        ActivityLog::log('Promotion Status Toggled', "Admin toggled promotion status for #{$promotion->id} to " . ($promotion->is_active ? 'Active' : 'Inactive'), 'admin', Auth::guard('admin')->id(), Auth::guard('admin')->user()->name ?? 'Admin');

        \Illuminate\Support\Facades\Cache::forget('lak44_public_catalog_bootstrap_v2');

        return redirect()->back()->with('success', "প্রমোশন স্ট্যাটাস " . ($promotion->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়') . " করা হয়েছে।");
    }

    public function destroy($id)
    {
        $promotion = Promotion::findOrFail($id);
        $title = $promotion->title_en;
        $promotion->delete();

        ActivityLog::log('Promotion Deleted', "Admin deleted promotion: {$title}", 'admin', Auth::guard('admin')->id(), Auth::guard('admin')->user()->name ?? 'Admin');

        \Illuminate\Support\Facades\Cache::forget('lak44_public_catalog_bootstrap_v2');

        return redirect()->back()->with('success', 'প্রমোশনটি সফলভাবে মুছে ফেলা হয়েছে।');
    }
}
