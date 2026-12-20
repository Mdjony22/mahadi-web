<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Player;
use App\Models\Setting;
use App\Services\MhPay\MhPayConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlatformThreeFixesTest extends TestCase
{
    use RefreshDatabase;

    private function enableMhPay(): void
    {
        Setting::set(MhPayConfig::KEY_MANUAL_ENABLED, '0');
        Setting::set(MhPayConfig::KEY_BASE_URL, 'https://entrepreneur.mhpaybd.com/api/v1');
        Setting::set(MhPayConfig::KEY_ORIGIN, 'https://lak44.test');
        MhPayConfig::storeSecret(MhPayConfig::KEY_API_KEY, 'test_branch_key_12345');
        Setting::set(MhPayConfig::KEY_DEPOSIT_MIN, '120');
        Setting::set(MhPayConfig::KEY_DEPOSIT_MAX, '50000');
    }

    public function test_deposit_and_withdraw_data_immediately_reflect_mhpay_provider_changes(): void
    {
        $this->enableMhPay();

        $player = Player::create([
            'name' => 'Live Sync Player',
            'username' => 'livesyncplayer',
            'phone' => '01988880001',
            'password' => Hash::make('secret123'),
            'balance' => 1500.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        Http::fake([
            'https://entrepreneur.mhpaybd.com/api/v1/payment/gateways' => Http::sequence()
                ->push([
                    'success' => true,
                    'statusCode' => 200,
                    'data' => [
                        ['id' => 'gw-1', 'name' => 'bKash', 'code' => 'BKASH', 'category' => 'MFS', 'type' => 'Personal', 'icon_url' => 'https://pay.mhpaybd.com/bkash.png'],
                    ],
                ], 200)
                ->push([
                    'success' => true,
                    'statusCode' => 200,
                    'data' => [
                        ['id' => 'gw-1', 'name' => 'bKash', 'code' => 'BKASH', 'category' => 'MFS', 'type' => 'Personal', 'icon_url' => 'https://pay.mhpaybd.com/bkash.png'],
                        ['id' => 'gw-2', 'name' => 'Nagad', 'code' => 'NAGAD', 'category' => 'MFS', 'type' => 'Agent', 'icon_url' => 'https://pay.mhpaybd.com/nagad.png'],
                    ],
                ], 200),
            'https://entrepreneur.mhpaybd.com/api/v1/payment/withdraw/methods' => Http::sequence()
                ->push([
                    'success' => true,
                    'data' => [
                        'methods' => [
                            ['code' => 'BKASH', 'name' => 'bKash Wallet', 'minAmount' => 100, 'maxAmount' => 25000, 'requiredFields' => [['key' => 'account', 'label' => 'Phone', 'type' => 'tel', 'required' => true]]],
                        ],
                    ],
                ], 200)
                ->push([
                    'success' => true,
                    'data' => [
                        'methods' => [
                            ['code' => 'BKASH', 'name' => 'bKash Wallet', 'minAmount' => 300, 'maxAmount' => 50000, 'requiredFields' => [['key' => 'account', 'label' => 'Phone', 'type' => 'tel', 'required' => true]]],
                            ['code' => 'NAGAD', 'name' => 'Nagad Wallet', 'minAmount' => 300, 'maxAmount' => 50000, 'requiredFields' => [['key' => 'account', 'label' => 'Phone', 'type' => 'tel', 'required' => true]]],
                        ],
                    ],
                ], 200),
        ]);

        // 1st call gets initial provider gateways & methods
        $dep1 = $this->actingAs($player, 'player')->getJson('/api/player/deposit-data');
        $dep1->assertOk();
        $this->assertStringContainsString('no-store', (string) $dep1->headers->get('Cache-Control'));
        $this->assertCount(1, $dep1->json('auto_deposit.gateways'));

        $wd1 = $this->actingAs($player, 'player')->getJson('/api/player/withdraw-data');
        $wd1->assertOk();
        $this->assertCount(1, $wd1->json('auto_withdraw_methods'));

        // Immediately after provider updates in MHPay panel -> 2nd call reflects new gateways & updated limits/methods without 5-min wait
        $dep2 = $this->actingAs($player, 'player')->getJson('/api/player/deposit-data');
        $dep2->assertOk();
        $this->assertCount(2, $dep2->json('auto_deposit.gateways'));
        $this->assertSame('Nagad', $dep2->json('auto_deposit.gateways.1.name'));

        $wd2 = $this->actingAs($player, 'player')->getJson('/api/player/withdraw-data');
        $wd2->assertOk();
        $this->assertCount(2, $wd2->json('auto_withdraw_methods'));
        $this->assertEquals(300, $wd2->json('auto_withdraw_methods.0.minAmount'));
        $this->assertSame('NAGAD', $wd2->json('auto_withdraw_methods.1.code'));
    }

    public function test_entry_popup_stays_enabled_when_admin_saves_system_settings_or_partial_notification_post(): void
    {
        $admin = Admin::create([
            'username' => 'admin_popup_guard',
            'name' => 'Popup Guard Admin',
            'email' => 'popupguard@lak44.com',
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        // Admin turns Entry Popup ON via Notification Center form
        $enableRes = $this->actingAs($admin, 'admin')->post(route('admin.notifications.update-inapp-popup'), [
            'inapp_popup_form_submitted' => '1',
            'entry_popup_enabled' => '1',
            'entry_popup_type' => 'image',
            'entry_popup_title' => 'Welcome Promo',
        ]);
        $enableRes->assertSessionHas('success');
        $this->assertSame('1', Setting::get('entry_popup_enabled'));

        // Admin subsequently saves System Settings (/admin/settings without entry_popup_enabled checkbox)
        $settingsRes = $this->actingAs($admin, 'admin')->post(route('admin.settings.update'), [
            'site_title' => 'LAK44 Gaming',
        ]);
        $settingsRes->assertSessionHas('success');

        // Entry popup MUST remain enabled ('1')
        $this->assertSame('1', Setting::get('entry_popup_enabled'));

        // Partial POST to updateInAppPopup without form marker must not accidentally disable it
        $partialRes = $this->actingAs($admin, 'admin')->post(route('admin.notifications.update-inapp-popup'), [
            'pause_notification_status' => 'disabled',
        ]);
        $partialRes->assertSessionHas('success');
        $this->assertSame('1', Setting::get('entry_popup_enabled'));

        // Explicit uncheck on full Notification Center In-App Popup form turns it OFF cleanly
        $disableRes = $this->actingAs($admin, 'admin')->post(route('admin.notifications.update-inapp-popup'), [
            'inapp_popup_form_submitted' => '1',
            'entry_popup_type' => 'image',
        ]);
        $disableRes->assertSessionHas('success');
        $this->assertSame('0', Setting::get('entry_popup_enabled'));
    }
}
