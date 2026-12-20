<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Models\Setting;
use App\Services\FirebaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminNotificationController extends Controller
{
    /**
     * Show the dedicated Notice & Popup Management page
     * Separated into:
     * 1. Firebase Web Push Notification (FCM)
     * 2. In-App Notice & Entry Popup System
     */
    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();

        // 1. Firebase System Data
        $firebaseConfigured = FirebaseService::isConfigured();
        $firebaseDetails = FirebaseService::getServiceAccountDetails();
        $firebaseWebConfig = FirebaseService::getWebConfig();
        $firebaseVapidKey = FirebaseService::getVapidKey();

        // Push Subscribers Statistics
        $totalSubscribers = PushSubscription::count();
        $fcmSubscribers = PushSubscription::whereNotNull('fcm_token')->where('fcm_token', '!=', '')->count();
        $adminSubscribers = PushSubscription::admins()->whereNotNull('fcm_token')->where('fcm_token', '!=', '')->count();
        $agentSubscribers = PushSubscription::where('user_type', 'agent')->orWhereNotNull('agent_id')->whereNotNull('fcm_token')->where('fcm_token', '!=', '')->count();
        $playerSubscribers = PushSubscription::where(function($q) {
            $q->where('user_type', 'player')->orWhereNull('user_type');
        })->whereNotNull('fcm_token')->where('fcm_token', '!=', '')->count();
        $recentSubscribers = PushSubscription::with(['player', 'admin', 'agent'])->latest()->take(10)->get();

        return view('admin.notifications', compact(
            'settings',
            'firebaseConfigured',
            'firebaseDetails',
            'firebaseWebConfig',
            'firebaseVapidKey',
            'totalSubscribers',
            'fcmSubscribers',
            'adminSubscribers',
            'agentSubscribers',
            'playerSubscribers',
            'recentSubscribers'
        ));
    }

    /**
     * SYSTEM 1: Send Real-Time Firebase Cloud Messaging (Web Push)
     */
    public function sendFirebasePush(Request $request)
    {
        $request->validate([
            'push_title' => 'required|string|max:200',
            'push_message' => 'required|string|max:1000',
            'push_link' => 'nullable|string|max:500',
            'push_icon' => 'nullable|string|max:500',
            'push_image' => 'nullable|string|max:500',
        ]);

        $title = trim($request->input('push_title'));
        $message = trim($request->input('push_message'));
        $link = trim($request->input('push_link') ?: '/');
        $icon = trim($request->input('push_icon') ?: '/images/logo.png');
        $image = trim($request->input('push_image') ?: '');

        // Handle uploaded image file for push banner
        if ($request->hasFile('push_image_file')) {
            $dest = public_path('uploads/push');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $file = $request->file('push_image_file');
            $filename = 'push_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($file);
            $file->move($dest, $filename);
            $image = '/uploads/push/' . $filename;
        }

        // Save last sent notification data in settings for reference
        Setting::set('last_push_title', $title);
        Setting::set('last_push_message', $message);
        Setting::set('last_push_link', $link);
        if ($image) {
            Setting::set('last_push_image', $image);
        }
        Setting::set('last_push_sent_at', time());

        // Check target audience (all, admins, agents, players, test_token)
        $target = $request->input('target', 'all');
        $testToken = trim($request->input('test_token', ''));

        if ($target === 'admins' && !FirebaseService::isAdminPushEnabled()) {
            return redirect()->back()->with('error', 'অ্যাডমিন পুশ নোটিফিকেশন সিস্টেম সেটিংস থেকে বন্ধ (Disabled) রয়েছে। অনুগ্রহ করে সেটিংস থেকে অন করুন।');
        }

        if ($target === 'test_token' && !empty($testToken)) {
            $result = FirebaseService::sendPushToTokens([$testToken], $title, $message, $link, $icon, $image);
        } elseif ($target === 'admins') {
            $tokens = PushSubscription::admins()->whereNotNull('fcm_token')->where('fcm_token', '!=', '')->pluck('fcm_token')->unique()->values()->toArray();
            $result = FirebaseService::sendPushToTokens($tokens, $title, $message, $link, $icon, $image);
        } elseif ($target === 'agents') {
            $tokens = PushSubscription::where('user_type', 'agent')->orWhereNotNull('agent_id')->whereNotNull('fcm_token')->where('fcm_token', '!=', '')->pluck('fcm_token')->unique()->values()->toArray();
            $result = FirebaseService::sendPushToTokens($tokens, $title, $message, $link, $icon, $image);
        } elseif ($target === 'players') {
            $tokens = PushSubscription::where(function($q) { $q->where('user_type', 'player')->orWhereNull('user_type'); })->whereNotNull('fcm_token')->where('fcm_token', '!=', '')->pluck('fcm_token')->unique()->values()->toArray();
            $result = FirebaseService::sendPushToTokens($tokens, $title, $message, $link, $icon, $image);
        } else {
            $result = FirebaseService::broadcastPush($title, $message, $link, $icon, $image);
        }

        if ($result['success'] > 0) {
            $msg = "ফায়ারবেস পুশ নোটিফিকেশন সফলভাবে সম্প্রচার করা হয়েছে! মোট ডিভাইস: {$result['total']}, সফল প্রেরণ: {$result['success']}";
            if ($result['failure'] > 0) {
                $msg .= ", ব্যর্থ: {$result['failure']}";
            }
            if (!empty($result['cleaned'])) {
                $msg .= " ({$result['cleaned']} টি মেয়াদোত্তীর্ণ টোকেন স্বয়ংক্রিয়ভাবে ক্লিন করা হয়েছে)";
            }
            return redirect()->route('admin.notifications.index', ['tab' => 'firebase'])->with('success', $msg);
        } else {
            $errMsg = "পুশ নোটিফিকেশন প্রেরণ ব্যর্থ হয়েছে। ";
            if (!empty($result['errors'])) {
                $errMsg .= implode(' | ', array_slice($result['errors'], 0, 2));
            } elseif ($result['total'] === 0) {
                $errMsg .= "সিস্টেমে কোনো সক্রিয় সাবস্ক্রাইবড ডিভাইস নেই। প্লেয়াররা সাইটে নোটিফিকেশন Allow করলে ডিভাইস যুক্ত হবে।";
            }
            return redirect()->route('admin.notifications.index', ['tab' => 'firebase'])->with('error', $errMsg);
        }
    }

    /**
     * SYSTEM 1: Save / Update Firebase Credentials & Keys
     */
    public function saveFirebaseConfig(Request $request)
    {
        $enabled = $request->has('firebase_push_enabled') ? '1' : '0';
        Setting::set('firebase_push_enabled', $enabled);

        if ($request->filled('firebase_vapid_key')) {
            Setting::set('firebase_vapid_key', trim($request->firebase_vapid_key));
        }

        if ($request->filled('firebase_web_config_json')) {
            $jsonStr = trim($request->firebase_web_config_json);
            $decoded = json_decode($jsonStr, true);
            if (is_array($decoded)) {
                Setting::set('firebase_web_config', $jsonStr);
            }
        }

        // Handle uploaded service account JSON file
        if ($request->hasFile('service_account_file')) {
            $file = $request->file('service_account_file');
            $content = file_get_contents($file->getRealPath());
            $decoded = json_decode($content, true);

            if (is_array($decoded) && !empty($decoded['project_id']) && !empty($decoded['private_key'])) {
                $destPath = storage_path('app/firebase-service-account.json');
                file_put_contents($destPath, $content);
                Setting::set('firebase_service_account_path', $destPath);
                // Clear cached OAuth token
                Cache::forget('firebase_fcm_access_token_' . md5($decoded['client_email'] ?? ''));
            } else {
                return redirect()->route('admin.notifications.index', ['tab' => 'firebase'])
                    ->with('error', 'প্রদত্ত সার্ভিস অ্যাকাউন্ট JSON ফাইলটি সঠিক নয় (Invalid Service Account JSON).');
            }
        }

        Cache::forget('lak44_public_catalog_bootstrap_v2');

        return redirect()->route('admin.notifications.index', ['tab' => 'firebase'])
            ->with('success', 'ফায়ারবেস পুশ কনফিগারেশন সফলভাবে সেভ করা হয়েছে।');
    }

    /**
     * SYSTEM 1: Delete all dead / invalid push subscriptions
     */
    public function clearDeadSubscribers()
    {
        $deleted = PushSubscription::whereNull('fcm_token')
            ->whereNull('endpoint')
            ->orWhere('fcm_token', '')
            ->delete();

        return redirect()->route('admin.notifications.index', ['tab' => 'firebase'])
            ->with('success', "সিস্টেম ক্লিন করা হয়েছে! মোট {$deleted} টি অবৈধ বা মেয়াদোত্তীর্ণ ডিভাইস রেকর্ড মুছে ফেলা হয়েছে।");
    }

    /**
     * SYSTEM 2: Update In-App Notice & Website Entry Popup
     */
    public function updateInAppPopup(Request $request)
    {
        // 1. User Panel Entry Popup System (only overwrite toggle when full In-App Popup form or toggle context submitted)
        if ($request->boolean('inapp_popup_form_submitted') || $request->has('entry_popup_enabled') || $request->has('entry_popup_type')) {
            $entryPopupEnabled = $request->has('entry_popup_enabled') ? '1' : '0';
            Setting::set('entry_popup_enabled', $entryPopupEnabled);
        }

        if ($request->filled('entry_popup_type')) {
            Setting::set('entry_popup_type', $request->entry_popup_type);
        }
        if ($request->has('entry_popup_link')) {
            Setting::set('entry_popup_link', trim($request->entry_popup_link));
        }
        if ($request->filled('entry_popup_title')) {
            Setting::set('entry_popup_title', trim($request->entry_popup_title));
        }
        if ($request->has('entry_popup_message')) {
            Setting::set('entry_popup_message', trim($request->entry_popup_message));
        }
        if ($request->filled('entry_popup_button_text')) {
            Setting::set('entry_popup_button_text', trim($request->entry_popup_button_text));
        }

        // Upload Entry Popup Banner Image
        if ($request->hasFile('entry_popup_image_file')) {
            $dest = public_path('uploads/popups');
            if (!file_exists($dest)) {
                mkdir($dest, 0777, true);
            }
            $pfile = $request->file('entry_popup_image_file');
            $pfilename = 'entry_popup_' . time() . '_' . uniqid() . '.' . \App\Support\SafeUpload::imageExtension($pfile);
            $pfile->move($dest, $pfilename);
            Setting::set('entry_popup_image', '/uploads/popups/' . $pfilename);
        } elseif ($request->filled('entry_popup_image')) {
            Setting::set('entry_popup_image', trim($request->entry_popup_image));
        }

        // 2. In-App Maintenance & Pause Notification
        $pauseNotificationEnabled = $request->has('pause_notification_enabled') ? '1' : '0';
        Setting::set('pause_notification_enabled', $pauseNotificationEnabled);

        $noticeStatus = $request->input('pause_notification_status', 'active');
        if ($pauseNotificationEnabled !== '1') {
            $noticeStatus = 'disabled';
        }
        Setting::set('pause_notification_status', $noticeStatus);

        if ($request->filled('pause_notification_title')) {
            Setting::set('pause_notification_title', trim($request->pause_notification_title));
        }
        if ($request->has('pause_notification_message')) {
            Setting::set('pause_notification_message', trim($request->pause_notification_message));
        }
        if ($request->has('pause_notification_link')) {
            Setting::set('pause_notification_link', trim($request->pause_notification_link));
        }
        if ($request->filled('pause_notification_button_text')) {
            Setting::set('pause_notification_button_text', trim($request->pause_notification_button_text));
        }

        if ($pauseNotificationEnabled === '1' && $noticeStatus === 'active') {
            Setting::set('pause_notification_updated_at', time());
        }

        Cache::forget('lak44_public_catalog_bootstrap_v2');

        return redirect()->route('admin.notifications.index', ['tab' => 'inapp'])
            ->with('success', 'ওয়েবসাইট এন্ট্রি পপআপ ও ইন-অ্যাপ নোটিশ সফলভাবে আপডেট করা হয়েছে।');
    }

    /**
     * Backwards-compatible alias for update
     */
    public function update(Request $request)
    {
        return $this->updateInAppPopup($request);
    }

    /**
     * Backwards-compatible alias for send-push
     */
    public function sendPushNotification(Request $request)
    {
        // If request has push_title, it's the new Firebase form
        if ($request->has('push_title')) {
            return $this->sendFirebasePush($request);
        }

        // Otherwise use old pause notification title and broadcast Firebase push too
        $title = $request->input('pause_notification_title', 'জরুরি নোটিশ / Important Notice');
        $message = $request->input('pause_notification_message', 'সম্মানিত প্লেয়ার, আজকের মেগা জ্যাকপট লাইভ হয়েছে!');
        $link = $request->input('pause_notification_link', '/');

        Setting::set('pause_notification_enabled', '1');
        Setting::set('pause_notification_status', 'active');
        Setting::set('pause_notification_updated_at', time());

        // Dispatch real Firebase Push too!
        FirebaseService::broadcastPush($title, $message, $link);

        Cache::forget('lak44_public_catalog_bootstrap_v2');

        return redirect()->route('admin.notifications.index')->with('success', 'নোটিফিকেশন সফলভাবে সেভ ও সম্প্রচার করা হয়েছে।');
    }

    /**
     * Quick Toggle / Pause / Resume for In-App Notice
     */
    public function togglePause(Request $request)
    {
        $status = $request->input('status', 'paused');
        Setting::set('pause_notification_status', $status);
        
        if ($status === 'active') {
            Setting::set('pause_notification_enabled', '1');
            Setting::set('pause_notification_updated_at', time());
        } elseif ($status === 'paused') {
            Setting::set('pause_notification_enabled', '1');
        } else {
            Setting::set('pause_notification_enabled', '0');
        }

        Cache::forget('lak44_public_catalog_bootstrap_v2');

        $msg = $status === 'paused' 
            ? 'ইন-অ্যাপ নোটিশ সাময়িকভাবে স্থগিত (Paused) করা হয়েছে।' 
            : ($status === 'active' ? 'ইন-অ্যাপ নোটিশ সক্রিয় (Active) করা হয়েছে।' : 'ইন-অ্যাপ নোটিশ নিষ্ক্রিয় করা হয়েছে।');

        return redirect()->route('admin.notifications.index', ['tab' => 'inapp'])->with('success', $msg);
    }

    /**
     * Register / Update Admin Device FCM Token
     */
    public function saveAdminPushToken(Request $request)
    {
        $admin = \Illuminate\Support\Facades\Auth::guard('admin')->user() ?? \Illuminate\Support\Facades\Auth::user();
        if (!$admin) {
            return response()->json(['success' => false, 'message' => 'Unauthorized admin access'], 401);
        }

        $token = $request->input('fcm_token') ?? $request->input('token');
        if (!$token || str_starts_with((string)$token, 'http')) {
            return response()->json(['success' => false, 'message' => 'Valid FCM Token is required'], 422);
        }

        $sub = FirebaseService::registerDeviceToken(
            $token,
            'admin',
            $admin->id,
            $request->userAgent(),
            $request->input('device_uuid')
        );

        return response()->json([
            'success' => true,
            'message' => 'অ্যাডমিন ডিভাইস সফলভাবে পুশ নোটিফিকেশনে নিবন্ধিত হয়েছে।',
            'subscription_id' => $sub->id,
        ]);
    }
}
