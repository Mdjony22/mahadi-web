<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\Player;
use App\Models\User;
use App\Models\Slider;
use App\Models\Banner;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use App\Models\UserReward;
use App\Models\BetRecord;
use App\Models\AgentSecuritySignal;
use App\Services\AgentSecurityService;

class Version11ModulesTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;
    protected Agent $agent;
    protected Player $player;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
        ]);

        $this->agent = Agent::create([
            'name' => 'Test Agent',
            'username' => 'testagent',
            'phone' => '01711112222',
            'code' => 'AGT12345',
            'password' => Hash::make('password123'),
            'balance' => 1000.00,
            'last_login_ip' => '192.168.1.100',
        ]);

        $this->player = Player::create([
            'name' => 'Test Player',
            'username' => 'testplayer',
            'phone' => '01811112222',
            'password' => Hash::make('password123'),
            'balance' => 500.00,
            'bonus_balance' => 50.00,
            'last_login_ip' => '192.168.1.50',
        ]);

        $this->user = User::create([
            'name' => 'Web User',
            'username' => 'webuser',
            'phone' => '01911112222',
            'password' => Hash::make('password123'),
            'user_type' => 'player',
        ]);
        $this->user->wallet()->create(['balance' => 500.00, 'bonus_balance' => 50.00]);
    }

    /**
     * Module 1: Dashboard Image Slider Management & Rendering
     */
    public function test_module_1_dashboard_image_slider()
    {
        // 1. Admin creates a new image slider
        $storeRes = $this->actingAs($this->admin, 'admin')->post(route('admin.sliders.store'), [
            'title_bn' => 'টেস্ট মেগা বোনাস',
            'title_en' => 'Test Mega Bonus',
            'sub_bn' => 'সাবটাইটেল টেস্ট',
            'image_url' => 'https://images.unsplash.com/photo-1518609878373-06d740f60d8b',
            'link_url' => '/promotions',
            'sort_order' => 1,
        ]);
        $storeRes->assertSessionHas('success');

        $slider = Slider::where('title_bn', 'টেস্ট মেগা বোনাস')->first();
        $this->assertNotNull($slider);
        $this->assertEquals('Test Mega Bonus', $slider->title_en);

        // 2. Admin edits the slider
        $updateRes = $this->actingAs($this->admin, 'admin')->post(route('admin.sliders.update', $slider->id), [
            'title_bn' => 'আপডেটেড মেগা বোনাস',
            'title_en' => 'Updated Mega Bonus',
            'link_url' => '/promotions',
            'sort_order' => 2,
        ]);
        $updateRes->assertSessionHas('success');
        $this->assertEquals('আপডেটেড মেগা বোনাস', $slider->fresh()->title_bn);

        // 3. Admin toggles status & deletes
        $toggleRes = $this->actingAs($this->admin, 'admin')->post(route('admin.sliders.toggle', $slider->id));
        $toggleRes->assertSessionHas('success');
        $this->assertFalse($slider->fresh()->is_active);

        // 4. Public homepage renders active sliders
        $slider->fresh()->update(['is_active' => true]);
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertSee('আপডেটেড মেগা বোনাস');
    }

    /**
     * Module 2: Sidebar Promotional Banners Management
     */
    public function test_module_2_sidebar_promotional_banners()
    {
        // 1. Admin adds a new sidebar banner
        $bannerRes = $this->actingAs($this->admin, 'admin')->post(route('admin.banners.store'), [
            'type' => 'sidebar',
            'title' => 'VIP Club Sidebar Promo',
            'image_url' => 'https://images.unsplash.com/photo-1541278107931-e006523892df',
            'target_url' => '/promotions',
            'sort_order' => 1,
        ]);
        $bannerRes->assertSessionHas('success');

        $banner = Banner::where('type', 'sidebar')->where('title', 'VIP Club Sidebar Promo')->first();
        $this->assertNotNull($banner);

        // 2. Homepage layout contains the dynamic sidebar banner
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertSee('VIP Club Sidebar Promo');
    }

    /**
     * Module 3: Homepage Footer-Above Banner Slider
     */
    public function test_module_3_homepage_footer_above_banner_slider()
    {
        // 1. Admin creates a footer slider banner
        $footerRes = $this->actingAs($this->admin, 'admin')->post(route('admin.banners.store'), [
            'type' => 'footer_slider',
            'title' => 'Mega Cashback 10% Guaranteed',
            'image_url' => 'https://images.unsplash.com/photo-1579621970563-ebec7560ff3e',
            'target_url' => '/promotions',
            'sort_order' => 1,
        ]);
        $footerRes->assertSessionHas('success');

        $fBanner = Banner::where('type', 'footer_slider')->where('title', 'Mega Cashback 10% Guaranteed')->first();
        $this->assertNotNull($fBanner);

        // 2. Homepage renders the footer slider
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertSee('Mega Cashback 10% Guaranteed');
    }

    /**
     * Module 4: Player Profile Menu 4 Sections, Bet History, Turnover & Voucher Claims
     */
    public function test_module_4_player_profile_menu_and_actions()
    {
        // 1. Profile Page / SPA loads for authenticated player
        $profileRes = $this->actingAs($this->player, 'player')->get(route('profile.index'));
        $profileRes->assertStatus(200);

        // 2. Test Voucher Claiming
        $voucher = Voucher::create([
            'code' => 'TESTVOUCHER50',
            'title' => 'Test ৳50 Voucher',
            'amount' => 50.00,
            'max_claims' => 10,
            'claims_count' => 0,
            'is_active' => true,
        ]);

        $initialBalance = (float) $this->player->balance;
        $claimRes = $this->actingAs($this->player, 'player')->post(route('profile.voucher.claim'), [
            'voucher_code' => 'TESTVOUCHER50',
        ]);
        $claimRes->assertSessionHas('success');
        $this->assertEquals($initialBalance + 50.00, (float) $this->player->fresh()->balance);

        // Prevent duplicate claims
        $dupClaim = $this->actingAs($this->player, 'player')->post(route('profile.voucher.claim'), [
            'voucher_code' => 'TESTVOUCHER50',
        ]);
        $dupClaim->assertSessionHas('error');

        // 3. Test Daily Check-in Reward Claim
        $rewardRes = $this->actingAs($this->player, 'player')->post(route('profile.reward.claim'));
        $rewardRes->assertSessionHas('success');
        $this->assertGreaterThan(50.00, (float) $this->player->fresh()->bonus_balance);

        // 4. Test Password Update
        $pwRes = $this->actingAs($this->player, 'player')->post(route('profile.password'), [
            'current_password' => 'password123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);
        $pwRes->assertSessionHas('success');
        $this->assertTrue(Hash::check('newpassword123', $this->player->fresh()->password));
    }

    /**
     * Module 5: Agent Security Enhancement Multi-Signal Anti-Abuse Detection
     */
    public function test_module_5_agent_security_enhancement()
    {
        // 1. Simulate a player registered with the EXACT IP as the agent (IP Overlap Signal)
        $fakePlayer = Player::create([
            'name' => 'Fake Player Clone',
            'username' => 'fakeclone1',
            'phone' => '01899991111',
            'password' => Hash::make('password123'),
            'last_login_ip' => '192.168.1.100', // Matches agent's last_login_ip
        ]);

        // Run Security Analysis
        $analysis = AgentSecurityService::analyzeRegistration($fakePlayer, 'AGT12345');
        
        $this->assertTrue($analysis['is_flagged']);
        $this->assertGreaterThanOrEqual(30, $analysis['risk_score']);

        // Verify security signal recorded in database
        $this->assertDatabaseHas('agent_security_signals', [
            'agent_id' => $this->agent->id,
            'player_id' => $fakePlayer->id,
            'signal_type' => 'ip_overlap',
        ]);

        // 2. Admin Security Dashboard can access signals and update status
        $securityPage = $this->actingAs($this->admin, 'admin')->get(route('admin.security.index'));
        $securityPage->assertStatus(200);
        $securityPage->assertSee('Agent Security', false);
        $securityPage->assertSee('IP Overlap', false);

        $signal = AgentSecuritySignal::where('signal_type', 'ip_overlap')->first();

        // Admin updates status to investigating
        $statusRes = $this->actingAs($this->admin, 'admin')->post(route('admin.security.signal-status', $signal->id), [
            'status' => 'investigating',
            'admin_notes' => 'Auditing IP logs with telecom subnet.',
        ]);
        $statusRes->assertSessionHas('success');
        $this->assertEquals('investigating', $signal->fresh()->status);
    }

    /**
     * Media Manager Routes Verification
     */
    public function test_admin_media_manager_routes()
    {
        $indexRes = $this->actingAs($this->admin, 'admin')->get(route('admin.media.index'));
        $indexRes->assertStatus(200);

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('banner.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $uploadRes = $this->actingAs($this->admin, 'admin')->post(route('admin.media.upload'), [
            'file' => $file,
        ]);
        $uploadRes->assertSessionHas('success');

        $this->assertDatabaseHas('media_files', [
            'original_name' => 'banner.png',
        ]);
    }

    /**
     * Settings Routes Verification
     */
    public function test_admin_settings_routes()
    {
        $viewRes = $this->actingAs($this->admin, 'admin')->get(route('admin.settings'));
        $viewRes->assertStatus(200);

        $logoFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('custom_logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $updateRes = $this->actingAs($this->admin, 'admin')->post(route('admin.settings.update'), [
            'site_name' => 'LAK44 Gaming Global',
            'currency_code' => 'BDT',
            'site_logo_file' => $logoFile,
            'logo_text' => 'LAK44 PRO',
        ]);
        $updateRes->assertSessionHas('success');

        $this->assertEquals('LAK44 Gaming Global', \App\Models\Setting::get('site_name'));
        $this->assertNotEmpty(\App\Models\Setting::get('site_logo'));
        $this->assertStringContainsString('site_logo_', \App\Models\Setting::get('site_logo'));

        // Verify homepage renders with logo
        $homeRes = $this->get(route('home'));
        $homeRes->assertStatus(200);
        $homeRes->assertSee(basename(\App\Models\Setting::get('site_logo')));
    }
}
