<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Player;
use App\Models\Agent;
use App\Models\AgentDeposit;
use App\Models\AgentTransaction;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\DepositMethod;
use App\Models\WithdrawMethod;
use App\Models\Promotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;

class NewMinimalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createAdmin(): Admin
    {
        return Admin::firstOrCreate(
            ['username' => 'test_admin_user'],
            [
                'name' => 'Test Admin',
                'phone' => '01799999901',
                'email' => 'admin_test@lak44.com',
                'password' => Hash::make('admin123'),
                'role' => 'superadmin',
                'status' => 'active',
                'is_active' => true,
            ]
        );
    }

    private function createAgent(): Agent
    {
        $agentModel = Agent::firstOrCreate(
            ['username' => 'test_agent_user'],
            [
                'name' => 'Test Agent User',
                'phone' => '01799999902',
                'password' => Hash::make('test1234'),
                'code' => 'AGT-9902',
                'balance' => 50000.00,
                'commission_balance' => 0.00,
                'commission_rate' => 5.0,
                'status' => 'active',
                'is_active' => true,
            ]
        );
        $agentModel->update(['balance' => 50000.00]);

        return $agentModel;
    }

    #[Test]
    public function test_1_player_receives_permanent_unique_id()
    {
        $player1 = Player::create([
            'name' => 'Player One',
            'username' => 'player_unique_1',
            'phone' => '01811111101',
            'email' => 'p1@lak44.com',
            'password' => Hash::make('pass123'),
            'status' => 'active',
        ]);

        $player2 = Player::create([
            'name' => 'Player Two',
            'username' => 'player_unique_2',
            'phone' => '01811111102',
            'email' => 'p2@lak44.com',
            'password' => Hash::make('pass123'),
            'status' => 'active',
        ]);

        $this->assertNotEmpty($player1->player_id);
        $this->assertNotEmpty($player2->player_id);
        $this->assertNotEquals($player1->player_id, $player2->player_id);
        $this->assertStringStartsWith('Lak', $player1->player_id);
        $this->assertStringStartsWith('Lak', $player2->player_id);
    }

    #[Test]
    public function test_2_agent_can_topup_player_using_unique_player_id()
    {
        $agentModel = $this->createAgent();

        $player = Player::create([
            'name' => 'Player Target',
            'username' => 'target_player_lak',
            'phone' => '01899999999',
            'email' => 'target@lak44.com',
            'password' => Hash::make('pass123'),
            'balance' => 0.00,
            'status' => 'active',
        ]);

        $playerId = $player->player_id;

        $response = $this->actingAs($agentModel, 'agent')->post(route('agent.transaction.process'), [
            'type' => 'deposit',
            'target_user' => $playerId,
            'amount' => 1000,
        ]);

        $response->assertSessionHas('success');

        $player->refresh();
        $this->assertGreaterThanOrEqual(1000, (float) $player->balance);

        $agentModel->refresh();
        $this->assertEquals(49000.00, (float) $agentModel->balance);
        $this->assertGreaterThan(0, (float) $agentModel->commission_balance);
    }

    #[Test]
    public function test_5_promotion_crud_management_syncs_to_player_portal()
    {
        $admin = $this->createAdmin();

        // 1. Create Promotion
        $storeResponse = $this->actingAs($admin, 'admin')->post(route('admin.promotions.store'), [
            'title_bn' => '৫০% সাপ্তাহিক বোনাস',
            'title_en' => '50% Weekly Reload Bonus',
            'desc_bn' => 'প্রতি সপ্তাহে ৫০% ডিপোজিট বোনাস উপভোগ করুন।',
            'desc_en' => 'Enjoy 50% deposit bonus every week.',
            'button_text_bn' => 'বোনাস দাবি করুন',
            'button_text_en' => 'Claim Bonus',
            'link_url' => '/deposit',
            'banner_url' => '/assets/images/weekly-promo.jpg',
            'sort_order' => 1,
            'is_active' => 1,
        ]);
        $storeResponse->assertSessionHas('success');

        $promo = Promotion::where('title_en', '50% Weekly Reload Bonus')->first();
        $this->assertNotNull($promo);
        $this->assertTrue((bool) $promo->is_active);

        // 2. View on Player Promotion Page
        $playerPromoPage = $this->getJson(route('promotions'));
        $playerPromoPage->assertStatus(200);
        $playerPromoPage->assertSee('৫০% সাপ্তাহিক বোনাস');

        // 3. Update Promotion
        $updateResponse = $this->actingAs($admin, 'admin')->post(route('admin.promotions.update', $promo->id), [
            'title_bn' => '১০০% মেগা বোনাস',
            'title_en' => '100% Mega Reload Bonus',
            'desc_bn' => 'আপডেটেড মেগা অফার।',
            'desc_en' => 'Updated mega reload offer.',
            'button_text_bn' => 'এখনই নিন',
            'button_text_en' => 'Get Now',
            'link_url' => '/deposit',
            'banner_url' => '/assets/images/mega-promo.jpg',
            'sort_order' => 2,
            'is_active' => 1,
        ]);
        $updateResponse->assertSessionHas('success');

        $promo->refresh();
        $this->assertEquals('১০০% মেগা বোনাস', $promo->title_bn);

        // 4. Toggle Status to Inactive
        $this->actingAs($admin, 'admin')->post(route('admin.promotions.toggle', $promo->id));
        $promo->refresh();
        $this->assertFalse((bool) $promo->is_active);

        // Inactive promo should not appear on player page
        $playerPromoPage2 = $this->getJson(route('promotions'));
        $playerPromoPage2->assertDontSee('১০০% মেগা বোনাস');

        // 5. Delete Promotion
        $deleteResponse = $this->actingAs($admin, 'admin')->delete(route('admin.promotions.destroy', $promo->id));
        $deleteResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('promotions', ['id' => $promo->id]);
    }

    #[Test]
    public function test_6_dashboard_summary_cards_calculate_real_statistics()
    {
        $admin = $this->createAdmin();

        $depMethod = DepositMethod::firstOrCreate(['name' => 'bKash'], ['account_number' => '01711223344', 'type' => 'manual', 'is_active' => true]);
        $wdMethod = WithdrawMethod::firstOrCreate(['name' => 'Nagad'], ['is_active' => true]);

        $player = Player::create([
            'name' => 'Stat Player',
            'username' => 'stat_player',
            'phone' => '01811223399',
            'password' => Hash::make('pass123'),
            'status' => 'active',
        ]);

        // Create approved Player Deposit today
        DepositRequest::create([
            'user_id' => $player->id,
            'player_id' => $player->id,
            'deposit_method_id' => $depMethod->id,
            'amount' => 5000.00,
            'sender_number' => '01711000000',
            'transaction_id' => 'TXN5000',
            'status' => 'approved',
            'created_at' => Carbon::now(),
        ]);

        // Create approved Player Withdrawal today
        WithdrawalRequest::create([
            'user_id' => $player->id,
            'player_id' => $player->id,
            'payment_method' => 'Nagad',
            'amount' => 2000.00,
            'status' => 'approved',
            'account_number' => '01711000000',
            'created_at' => Carbon::now(),
        ]);

        $agent = Agent::firstOrCreate(['username' => 'stat_agent'], [
            'name' => 'Stat Agent',
            'phone' => '01711229988',
            'code' => 'AGT-8888',
            'password' => Hash::make('pass123'),
            'balance' => 20000,
            'commission_balance' => 0,
            'status' => 'active',
            'is_active' => true,
        ]);
        AgentDeposit::create([
            'deposit_number' => 'ADEP-999',
            'agent_id' => $agent->id,
            'payment_method_name' => 'bKash',
            'transaction_id' => 'TXN-AGENT-1',
            'amount' => 15000.00,
            'status' => 'approved',
            'created_at' => Carbon::now(),
        ]);
        AgentTransaction::create([
            'agent_id' => $agent->id,
            'type' => 'deposit',
            'amount' => 3000.00,
            'commission' => 150.00,
            'target_user_identifier' => 'stat_player',
            'created_at' => Carbon::now(),
        ]);

        $dashResponse = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));
        $dashResponse->assertStatus(200);

        // Verify summary values rendered
        $dashResponse->assertSee(number_format(5000, 2));
        $dashResponse->assertSee(number_format(2000, 2));
        $dashResponse->assertSee(number_format(15000, 2));
        $dashResponse->assertSee(number_format(150, 2));
    }

    #[Test]
    public function test_7_dashboard_deposit_withdrawal_history_filters()
    {
        $admin = $this->createAdmin();

        $depMethod = DepositMethod::firstOrCreate(['name' => 'bKash'], ['account_number' => '01711223344', 'type' => 'manual', 'is_active' => true]);
        $player = Player::create([
            'name' => 'History Player',
            'username' => 'history_tester',
            'phone' => '01811223388',
            'password' => Hash::make('pass123'),
            'status' => 'active',
        ]);

        // Today deposit
        $todayDep = DepositRequest::create([
            'user_id' => $player->id,
            'player_id' => $player->id,
            'deposit_method_id' => $depMethod->id,
            'amount' => 7777.00,
            'sender_number' => '01711000000',
            'transaction_id' => 'TXN7777',
            'status' => 'approved',
        ]);
        $todayDep->timestamps = false;
        $todayDep->created_at = Carbon::now();
        $todayDep->save();

        // 2 weeks ago deposit
        $pastDeposit = DepositRequest::create([
            'user_id' => $player->id,
            'player_id' => $player->id,
            'deposit_method_id' => $depMethod->id,
            'amount' => 3333.00,
            'sender_number' => '01711000000',
            'transaction_id' => 'TXN3333',
            'status' => 'approved',
        ]);
        $pastDeposit->timestamps = false;
        $pastDeposit->created_at = Carbon::now()->subWeeks(2);
        $pastDeposit->save();

        // Test Today filter
        $todayResp = $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['history_period' => 'today']));
        $todayResp->assertStatus(200);
        $todayHistory = $todayResp->viewData('sortedHistory');
        $this->assertTrue($todayHistory->contains('amount', 7777.00));
        $this->assertFalse($todayHistory->contains('amount', 3333.00));

        // Test Custom Date Range filter matching 2 weeks ago
        $customResp = $this->actingAs($admin, 'admin')->get(route('admin.dashboard', [
            'history_period' => 'custom',
            'start_date' => Carbon::now()->subWeeks(3)->format('Y-m-d'),
            'end_date' => Carbon::now()->subWeeks(1)->format('Y-m-d'),
        ]));
        $customResp->assertStatus(200);
        $customHistory = $customResp->viewData('sortedHistory');
        $this->assertTrue($customHistory->contains('amount', 3333.00));
        $this->assertFalse($customHistory->contains('amount', 7777.00));
        $customResp->assertSee('3,333.00');
    }
}
