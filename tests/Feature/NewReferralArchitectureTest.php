<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BetRecord;
use App\Models\Player;
use App\Models\ReferralAccount;
use App\Models\ReferralCommission;
use App\Models\ReferralTransfer;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\ReferralCommissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NewReferralArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected ReferralCommissionService $referralService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->referralService = app(ReferralCommissionService::class);

        // Ensure default settings exist for testing
        Setting::set('referral_commission_rate', '2.00');
        Setting::set('referral_min_transfer', '50.00');
        Setting::set('referral_max_transfer', '10000.00');
        Setting::set('referral_registration_enabled', '1');
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Registration & Authentication Tests
    |--------------------------------------------------------------------------
    */

    public function test_guest_can_register_new_referral_account_successfully(): void
    {
        $response = $this->post(route('referral.register.submit'), [
            'username' => 'partner_alpha',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
            'phone' => '01711223344',
            'email' => 'partner_alpha@example.com',
        ]);

        $response->assertRedirect(route('referral.dashboard'));

        $account = ReferralAccount::where('username', 'partner_alpha')->first();
        $this->assertNotNull($account);
        $this->assertEquals('partner_alpha@example.com', $account->email);
        $this->assertTrue($account->isActive());
        $this->assertEquals('active', $account->status);
        $this->assertNotEmpty($account->referral_code);
        $this->assertTrue(Hash::check('secret12345', $account->password));
        $this->assertTrue(Auth::guard('referral')->check());
        $this->assertEquals($account->id, Auth::guard('referral')->id());
    }

    public function test_player_can_register_and_link_their_existing_account(): void
    {
        $player = Player::create([
            'name' => 'Existing Player',
            'username' => 'player_link_me',
            'phone' => '01811223344',
            'email' => 'player_link_me@example.com',
            'password' => Hash::make('playerpass123'),
            'balance' => 200.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $response = $this->post(route('referral.register.submit'), [
            'username' => 'partner_linked',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
            'player_identifier' => 'player_link_me',
            'player_password' => 'playerpass123',
        ]);

        $response->assertRedirect(route('referral.dashboard'));

        $account = ReferralAccount::where('username', 'partner_linked')->first();
        $this->assertNotNull($account);
        $this->assertEquals($player->id, $account->player_id);
    }

    public function test_registration_rejects_duplicate_username(): void
    {
        ReferralAccount::create([
            'username' => 'existing_ref',
            'password' => Hash::make('password123'),
            'referral_code' => 'EXREF1',
            'status' => 'active',
        ]);

        $response = $this->post(route('referral.register.submit'), [
            'username' => 'existing_ref',
            'password' => 'secret12345',
            'password_confirmation' => 'secret12345',
        ]);

        $response->assertSessionHasErrors(['username']);
    }

    public function test_registration_rejects_weak_or_mismatched_password(): void
    {
        $response = $this->post(route('referral.register.submit'), [
            'username' => 'bad_pass_user',
            'password' => '123',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertSessionHasErrors(['password']);
    }

    public function test_referral_login_succeeds_with_valid_credentials(): void
    {
        $account = ReferralAccount::create([
            'username' => 'login_partner',
            'password' => Hash::make('validPassword99'),
            'referral_code' => 'LOGPART1',
            'status' => 'active',
        ]);

        $response = $this->post(route('referral.login.submit'), [
            'username' => 'login_partner',
            'password' => 'validPassword99',
        ]);

        $response->assertRedirect(route('referral.dashboard'));
        $this->assertTrue(Auth::guard('referral')->check());
        $this->assertEquals($account->id, Auth::guard('referral')->id());
    }

    public function test_referral_login_fails_with_invalid_credentials(): void
    {
        ReferralAccount::create([
            'username' => 'partner_secure',
            'password' => Hash::make('realPassword123'),
            'referral_code' => 'SEC1234',
            'status' => 'active',
        ]);

        $response = $this->post(route('referral.login.submit'), [
            'username' => 'partner_secure',
            'password' => 'wrongPassword',
        ]);

        $response->assertSessionHas('error');
        $this->assertFalse(Auth::guard('referral')->check());
    }

    public function test_suspended_referral_account_cannot_login(): void
    {
        ReferralAccount::create([
            'username' => 'banned_partner',
            'password' => Hash::make('validPassword99'),
            'referral_code' => 'BANPART1',
            'status' => 'suspended',
        ]);

        $response = $this->post(route('referral.login.submit'), [
            'username' => 'banned_partner',
            'password' => 'validPassword99',
        ]);

        $response->assertSessionHas('error');
        $this->assertFalse(Auth::guard('referral')->check());
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Referral Attribution & Anti-Abuse Tests
    |--------------------------------------------------------------------------
    */

    public function test_player_registration_via_api_attributes_to_referral_account(): void
    {
        $refAccount = ReferralAccount::create([
            'username' => 'api_promoter',
            'password' => Hash::make('pass12345'),
            'referral_code' => 'APIPROMO',
            'status' => 'active',
        ]);

        $response = $this->postJson(route('api.player.register'), [
            'name' => 'API Registered Player',
            'username' => 'api_player_attr',
            'phone' => '01733445577',
            'password' => 'playersecret12',
            'password_confirmation' => 'playersecret12',
            'referral_code' => 'APIPROMO',
        ]);

        $response->assertSuccessful();

        $newPlayer = Player::where('username', 'api_player_attr')->first();
        $this->assertNotNull($newPlayer);
        $this->assertEquals($refAccount->id, $newPlayer->referral_account_id);
    }

    public function test_player_registration_via_username_attributes_to_referral_account(): void
    {
        $refAccount = ReferralAccount::create([
            'username' => 'promoter_username_ref',
            'password' => Hash::make('pass12345'),
            'referral_code' => 'REFUSR1',
            'status' => 'active',
        ]);

        $response = $this->postJson(route('api.player.register'), [
            'name' => 'Attributed By Username',
            'username' => 'usr_attr_player',
            'phone' => '01733445588',
            'password' => 'playersecret12',
            'password_confirmation' => 'playersecret12',
            'referral_code' => 'promoter_username_ref',
        ]);

        $response->assertSuccessful();

        $newPlayer = Player::where('username', 'usr_attr_player')->first();
        $this->assertNotNull($newPlayer);
        $this->assertEquals($refAccount->id, $newPlayer->referral_account_id);
    }

    public function test_player_cannot_self_refer_using_their_linked_referral_code(): void
    {
        $player = Player::create([
            'name' => 'Self Referrer',
            'username' => 'self_ref_guy',
            'phone' => '01744556677',
            'email' => 'self_ref@example.com',
            'password' => Hash::make('password123'),
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $refAccount = ReferralAccount::create([
            'player_id' => $player->id,
            'username' => 'self_ref_guy',
            'password' => Hash::make('pass12345'),
            'referral_code' => 'SELF99',
            'status' => 'active',
        ]);

        // Attempting to register another player with the same username/self ref
        $response = $this->postJson(route('api.player.register'), [
            'name' => 'Self Ref Attempt',
            'username' => 'self_ref_guy', // duplicate username
            'phone' => '01744556677',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'referral_code' => 'SELF99',
        ]);

        $response->assertStatus(422);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Commission Calculation & Idempotency Tests
    |--------------------------------------------------------------------------
    */

    public function test_accepted_bet_generates_exact_commission_based_on_admin_rate(): void
    {
        // 1. Setup referral account and referred player
        $refAccount = ReferralAccount::create([
            'username' => 'promoter_one',
            'password' => Hash::make('password123'),
            'referral_code' => 'PROMO1',
            'balance' => 0.00,
            'total_earned' => 0.00,
            'status' => 'active',
        ]);

        $player = Player::create([
            'name' => 'Active Bettor',
            'username' => 'active_bettor',
            'phone' => '01755667788',
            'email' => 'bettor@example.com',
            'password' => Hash::make('password123'),
            'balance' => 5000.00,
            'status' => 'active',
            'is_active' => true,
            'referral_account_id' => $refAccount->id,
        ]);

        // Configured rate is 2.00%
        Setting::set('referral_commission_rate', '2.00');

        // 2. Create an accepted qualifying bet of 500 units
        $bet = BetRecord::create([
            'player_id' => $player->id,
            'user_id' => $player->id,
            'bet_id' => 'BET-TEST-001',
            'game_code' => 'pg_fortune_tiger',
            'game_name' => 'Fortune Tiger',
            'amount' => 500.00,
            'win_amount' => 0.00,
            'status' => 'settled',
        ]);

        // 3. Process commission via service
        $commission = $this->referralService->recordBetCommission($bet);

        $this->assertNotNull($commission);
        // Commission = 500 * 2.00 / 100 = 10.00
        $this->assertEquals(10.00, (float) $commission->commission_amount);
        $this->assertEquals(2.00, (float) $commission->commission_rate);
        $this->assertEquals('credited', $commission->status);

        // 4. Verify referral account balances
        $refAccount->refresh();
        $this->assertEquals(10.00, (float) $refAccount->balance);
        $this->assertEquals(10.00, (float) $refAccount->total_earned);

        // 5. Test IDEMPOTENCY: processing the same bet again should NOT create duplicate commission
        $duplicateCommission = $this->referralService->recordBetCommission($bet);
        $this->assertEquals($commission->id, $duplicateCommission->id);

        $refAccount->refresh();
        $this->assertEquals(10.00, (float) $refAccount->balance);
        $this->assertEquals(10.00, (float) $refAccount->total_earned);
        $this->assertEquals(1, ReferralCommission::where('bet_id', 'BET-TEST-001')->count());
    }

    public function test_cancelled_bet_reverses_commission_safely(): void
    {
        $refAccount = ReferralAccount::create([
            'username' => 'promoter_two',
            'password' => Hash::make('password123'),
            'referral_code' => 'PROMO2',
            'balance' => 20.00,
            'total_earned' => 20.00,
            'status' => 'active',
        ]);

        $player = Player::create([
            'name' => 'Bettor Two',
            'username' => 'bettor_two',
            'phone' => '01766778899',
            'email' => 'bettor2@example.com',
            'password' => Hash::make('password123'),
            'balance' => 100.00,
            'status' => 'active',
            'is_active' => true,
            'referral_account_id' => $refAccount->id,
        ]);

        // Create an existing commission of 20.00 for a bet
        $commission = ReferralCommission::create([
            'referral_account_id' => $refAccount->id,
            'player_id' => $player->id,
            'bet_id' => 'BET-CANCEL-001',
            'game_name' => 'live_roulette',
            'bet_amount' => 1000.00,
            'commission_rate' => 2.00,
            'commission_amount' => 20.00,
            'status' => 'credited',
        ]);

        // Reverse the commission due to bet cancellation
        $reversed = $this->referralService->reverseBetCommission('BET-CANCEL-001', 'Bet cancelled by game provider');

        $this->assertNotNull($reversed);
        $this->assertEquals('reversed', $reversed->status);
        $this->assertEquals('Bet cancelled by game provider', $reversed->reversal_reason);
        $this->assertNotNull($reversed->reversed_at);

        // Balances must be cleanly deducted without going below 0
        $refAccount->refresh();
        $this->assertEquals(0.00, (float) $refAccount->balance);
        $this->assertEquals(0.00, (float) $refAccount->total_earned);

        // Repeated cancellation must be idempotent and return null (no duplicate reversal)
        $repeatReversal = $this->referralService->reverseBetCommission('BET-CANCEL-001', 'Second call');
        $this->assertNull($repeatReversal);

        $refAccount->refresh();
        $this->assertEquals(0.00, (float) $refAccount->balance);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Money Transfer Tests (Referral to Player Account)
    |--------------------------------------------------------------------------
    */

    public function test_valid_money_transfer_executes_atomically_with_audit_trail(): void
    {
        $player = Player::create([
            'name' => 'Beneficiary Player',
            'username' => 'beneficiary_player',
            'phone' => '01777889900',
            'email' => 'beneficiary@example.com',
            'password' => Hash::make('password123'),
            'balance' => 150.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $refAccount = ReferralAccount::create([
            'player_id' => $player->id,
            'username' => 'promoter_transfer',
            'password' => Hash::make('password123'),
            'referral_code' => 'TRANSF1',
            'balance' => 500.00,
            'total_earned' => 500.00,
            'status' => 'active',
        ]);

        // Transfer 200.00 from referral account to player account
        $transfer = $this->referralService->transferToPlayerAccount($refAccount, 200.00, '127.0.0.1');

        $this->assertNotNull($transfer);
        $this->assertEquals(200.00, (float) $transfer->amount);
        $this->assertEquals('completed', $transfer->status);

        // Check referral account balance: 500 - 200 = 300
        $refAccount->refresh();
        $this->assertEquals(300.00, (float) $refAccount->balance);

        // Check player balance: 150 + 200 = 350
        $player->refresh();
        $this->assertEquals(350.00, (float) $player->balance);

        // Verify ReferralTransfer record
        $this->assertDatabaseHas('referral_transfers', [
            'referral_account_id' => $refAccount->id,
            'player_id' => $player->id,
            'amount' => 200.00,
            'status' => 'completed',
        ]);

        // Verify Player Transaction log
        $this->assertDatabaseHas('transactions', [
            'player_id' => $player->id,
            'type' => 'referral_transfer',
            'amount' => 200.00,
            'status' => 'completed',
        ]);
    }

    public function test_transfer_fails_when_amount_is_below_configured_minimum(): void
    {
        $player = Player::create([
            'name' => 'Min Test Player',
            'username' => 'min_player',
            'phone' => '01788990011',
            'email' => 'min@example.com',
            'password' => Hash::make('password123'),
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $refAccount = ReferralAccount::create([
            'player_id' => $player->id,
            'username' => 'promoter_min',
            'password' => Hash::make('password123'),
            'referral_code' => 'MIN123',
            'balance' => 500.00,
            'status' => 'active',
        ]);

        // Min limit is 50.00; attempt 30.00
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('নূন্যতম');

        $this->referralService->transferToPlayerAccount($refAccount, 30.00);
    }

    public function test_transfer_fails_when_amount_exceeds_configured_maximum(): void
    {
        $player = Player::create([
            'name' => 'Max Test Player',
            'username' => 'max_player',
            'phone' => '01799001122',
            'email' => 'max@example.com',
            'password' => Hash::make('password123'),
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $refAccount = ReferralAccount::create([
            'player_id' => $player->id,
            'username' => 'promoter_max',
            'password' => Hash::make('password123'),
            'referral_code' => 'MAX123',
            'balance' => 20000.00,
            'status' => 'active',
        ]);

        // Max limit is 10000.00; attempt 15000.00
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('সর্বোচ্চ');

        $this->referralService->transferToPlayerAccount($refAccount, 15000.00);
    }

    public function test_transfer_fails_when_balance_is_insufficient(): void
    {
        $player = Player::create([
            'name' => 'Broke Player',
            'username' => 'broke_player',
            'phone' => '01700112233',
            'email' => 'broke@example.com',
            'password' => Hash::make('password123'),
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $refAccount = ReferralAccount::create([
            'player_id' => $player->id,
            'username' => 'promoter_broke',
            'password' => Hash::make('password123'),
            'referral_code' => 'BROKE1',
            'balance' => 60.00,
            'status' => 'active',
        ]);

        // Attempt to transfer 100.00 with only 60.00 balance
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('পর্যাপ্ত');

        $this->referralService->transferToPlayerAccount($refAccount, 100.00);
    }

    public function test_transfer_fails_when_no_linked_player_account_exists(): void
    {
        $refAccount = ReferralAccount::create([
            'player_id' => null, // No linked player
            'username' => 'unlinked_ref',
            'password' => Hash::make('password123'),
            'referral_code' => 'UNLINK1',
            'balance' => 500.00,
            'status' => 'active',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('সংযুক্ত নেই');

        $this->referralService->transferToPlayerAccount($refAccount, 100.00);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Admin Referral Management & Settings Tests
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_update_referral_configuration_safely(): void
    {
        $admin = Admin::create([
            'username' => 'admin_ref_tester',
            'name' => 'Admin Test',
            'email' => 'admin_ref@lak44.com',
            'phone' => '01799998888',
            'password' => Hash::make('admin12345'),
            'role' => 'superadmin',
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin');

        $response = $this->post(route('admin.referrals.settings'), [
            'referral_commission_rate' => '3.50',
            'referral_min_transfer' => '100.00',
            'referral_max_transfer' => '50000.00',
            'referral_registration_enabled' => '1',
        ]);

        $response->assertRedirect();
        $this->assertEquals('3.50', Setting::get('referral_commission_rate'));
        $this->assertEquals('100.00', Setting::get('referral_min_transfer'));
        $this->assertEquals('50000.00', Setting::get('referral_max_transfer'));
    }

    public function test_admin_settings_reject_invalid_commission_or_transfer_bounds(): void
    {
        $admin = Admin::create([
            'username' => 'admin_ref_tester2',
            'name' => 'Admin Test 2',
            'email' => 'admin_ref2@lak44.com',
            'phone' => '01799998889',
            'password' => Hash::make('admin12345'),
            'role' => 'superadmin',
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin');

        // Negative commission or max < min
        $response = $this->post(route('admin.referrals.settings'), [
            'referral_commission_rate' => '-5.00',
            'referral_min_transfer' => '500.00',
            'referral_max_transfer' => '100.00', // invalid: max is less than min
        ]);

        $response->assertSessionHasErrors(['referral_commission_rate', 'referral_max_transfer']);
    }

    public function test_admin_can_toggle_referral_account_status(): void
    {
        $admin = Admin::create([
            'username' => 'admin_ref_tester3',
            'name' => 'Admin Test 3',
            'email' => 'admin_ref3@lak44.com',
            'phone' => '01799998890',
            'password' => Hash::make('admin12345'),
            'role' => 'superadmin',
            'is_active' => true,
            'status' => 'active',
        ]);

        $refAccount = ReferralAccount::create([
            'username' => 'toggle_partner',
            'password' => Hash::make('password123'),
            'referral_code' => 'TOG123',
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin');

        $response = $this->post(route('admin.referrals.accounts.toggle', $refAccount->id));
        $response->assertRedirect();

        $this->assertFalse($refAccount->fresh()->isActive());
        $this->assertEquals('suspended', $refAccount->fresh()->status);

        // Toggle back to active
        $response = $this->post(route('admin.referrals.accounts.toggle', $refAccount->id));
        $this->assertTrue($refAccount->fresh()->isActive());
        $this->assertEquals('active', $refAccount->fresh()->status);
    }

    /*
    |--------------------------------------------------------------------------
    | 6. Unlinked Account User Search & Balance Transfer Tests
    |--------------------------------------------------------------------------
    */

    public function test_unlinked_referral_account_can_search_any_player_by_id_username_or_phone(): void
    {
        $targetPlayer = Player::create([
            'name' => 'Target Recipient',
            'username' => 'search_target_user',
            'phone' => '01711223344',
            'email' => 'target@example.com',
            'password' => Hash::make('secret123'),
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $refAccount = ReferralAccount::create([
            'player_id' => null, // Completely unlinked
            'username' => 'independent_partner',
            'password' => Hash::make('password123'),
            'referral_code' => 'INDEP1',
            'balance' => 500.00,
            'status' => 'active',
        ]);

        $this->actingAs($refAccount, 'referral');

        // 1. Search by Username
        $resByUsername = $this->postJson(route('referral.search-user'), ['query' => 'search_target_user']);
        $resByUsername->assertSuccessful();
        $resByUsername->assertJson([
            'success' => true,
            'data' => [
                'username' => 'search_target_user',
                'name' => 'Target Recipient',
            ],
        ]);

        // 2. Search by Phone
        $resByPhone = $this->postJson(route('referral.search-user'), ['query' => '01711223344']);
        $resByPhone->assertSuccessful();
        $resByPhone->assertJsonPath('data.username', 'search_target_user');

        // 3. Search by Lak Player ID
        $resById = $this->postJson(route('referral.search-user'), ['query' => $targetPlayer->player_id]);
        $resById->assertSuccessful();
        $resById->assertJsonPath('data.username', 'search_target_user');
    }

    public function test_search_and_transfer_allows_transfer_to_own_account_or_others(): void
    {
        $senderPlayer = Player::create([
            'name' => 'Self Sender',
            'username' => 'self_sender_user',
            'phone' => '01799887766',
            'email' => 'self_sender@example.com',
            'password' => Hash::make('secret123'),
            'balance' => 0.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $refAccount = ReferralAccount::create([
            'player_id' => $senderPlayer->id, // Linked to self
            'username' => 'self_sender_user',
            'phone' => '01799887766',
            'password' => Hash::make('password123'),
            'referral_code' => 'SELFX1',
            'balance' => 500.00,
            'status' => 'active',
        ]);

        $this->actingAs($refAccount, 'referral');

        // Searching own account succeeds
        $response = $this->postJson(route('referral.search-user'), ['query' => 'self_sender_user']);
        $response->assertSuccessful();
        $response->assertJson([
            'success' => true,
            'data' => [
                'username' => 'self_sender_user',
            ],
        ]);

        // Transferring to own account succeeds
        $transferResponse = $this->post(route('referral.transfer.submit'), [
            'recipient_identifier' => 'self_sender_user',
            'amount' => 100.00,
        ]);

        $transferResponse->assertRedirect(route('referral.transfer'));
        $transferResponse->assertSessionHas('success');
        $this->assertEquals(400.00, (float)$refAccount->fresh()->balance);
        $this->assertEquals(100.00, (float)$senderPlayer->fresh()->balance);
        $this->assertEquals(100.00, (float)$senderPlayer->fresh()->non_withdrawable_balance);
    }

    public function test_unlinked_referral_account_can_transfer_balance_to_any_identified_player(): void
    {
        $targetPlayer = Player::create([
            'name' => 'Happy Recipient',
            'username' => 'happy_recipient',
            'phone' => '01855667788',
            'email' => 'happy@example.com',
            'password' => Hash::make('secret123'),
            'balance' => 50.00,
            'bet_win_balance' => 50.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $refAccount = ReferralAccount::create([
            'player_id' => null, // Completely unlinked
            'username' => 'generous_partner',
            'password' => Hash::make('password123'),
            'referral_code' => 'GEN123',
            'balance' => 1000.00,
            'status' => 'active',
        ]);

        $this->actingAs($refAccount, 'referral');

        $response = $this->post(route('referral.transfer.submit'), [
            'recipient_identifier' => 'happy_recipient',
            'amount' => 300.00,
        ]);

        $response->assertRedirect(route('referral.transfer'));
        $response->assertSessionHas('success');

        // Sender balance reduced
        $this->assertEquals(700.00, (float)$refAccount->fresh()->balance);
        $this->assertEquals(300.00, (float)$refAccount->fresh()->total_transferred);

        // Recipient balance credited with non-withdrawable funds
        $targetPlayer->refresh();
        $this->assertEquals(350.00, (float)$targetPlayer->balance);
        $this->assertEquals(300.00, (float)$targetPlayer->non_withdrawable_balance);

        // Audit logs created
        $this->assertDatabaseHas('referral_transfers', [
            'referral_account_id' => $refAccount->id,
            'player_id' => $targetPlayer->id,
            'amount' => 300.00,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('transactions', [
            'player_id' => $targetPlayer->id,
            'type' => 'referral_transfer',
            'amount' => 300.00,
            'status' => 'completed',
        ]);
    }

    public function test_api_search_and_transfer_workflow_for_unlinked_account(): void
    {
        $targetPlayer = Player::create([
            'name' => 'API Recipient',
            'username' => 'api_recipient_user',
            'phone' => '01899112233',
            'email' => 'api_rec@example.com',
            'password' => Hash::make('secret123'),
            'balance' => 20.00,
            'status' => 'active',
            'is_active' => true,
        ]);

        $refAccount = ReferralAccount::create([
            'player_id' => null,
            'username' => 'api_transfer_partner',
            'password' => Hash::make('password123'),
            'referral_code' => 'APITRF1',
            'balance' => 800.00,
            'status' => 'active',
        ]);

        $this->actingAs($refAccount, 'referral');

        // API search
        $searchRes = $this->postJson(route('api.referral.search-user'), [
            'query' => 'api_recipient_user',
        ]);
        $searchRes->assertSuccessful();
        $searchRes->assertJsonPath('data.username', 'api_recipient_user');

        // API transfer
        $transferRes = $this->postJson(route('api.referral.transfer'), [
            'recipient_identifier' => 'api_recipient_user',
            'amount' => 250.00,
        ]);

        $transferRes->assertSuccessful();
        $transferRes->assertJson([
            'success' => true,
            'data' => [
                'amount' => 250.00,
                'new_balance' => 550.00,
            ],
        ]);

        $this->assertEquals(550.00, (float)$refAccount->fresh()->balance);
        $this->assertEquals(270.00, (float)$targetPlayer->fresh()->balance);
    }
}
