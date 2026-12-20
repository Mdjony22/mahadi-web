<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\Player;
use App\Models\DepositMethod;
use App\Models\WithdrawMethod;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class SaasPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $agent = Agent::firstOrCreate(
            ['username' => 'agent1'],
            [
                'name' => 'Master Agent',
                'phone' => '01600000000',
                'email' => 'agent1@example.com',
                'password' => \Illuminate\Support\Facades\Hash::make('password123'),
                'code' => 'AGT123',
                'balance' => 5000.00,
                'commission_balance' => 0.00,
                'commission_rate' => 5.00,
                'is_active' => true,
                'status' => 'active',
            ]
        );
        \App\Models\AgentProfile::firstOrCreate(
            ['agent_id' => $agent->id],
            ['agent_code' => 'AGT123', 'credit_limit' => 200000.00, 'used_limit' => 0.00, 'commission_rate' => 5.00]
        );
        Player::firstOrCreate(
            ['username' => 'player1'],
            [
                'name' => 'Player Account',
                'phone' => '01800000000',
                'email' => 'player1@example.com',
                'password' => \Illuminate\Support\Facades\Hash::make('password123'),
                'balance' => 1000.00,
                'status' => 'active',
                'is_active' => true,
            ]
        );
        DepositMethod::firstOrCreate(
            ['name' => 'bKash'],
            [
                'account_number' => '01700000000',
                'type' => 'Personal',
                'min_amount' => 100.00,
                'max_amount' => 50000.00,
                'is_active' => true,
            ]
        );
    }

    #[Test]
    public function public_home_and_promotions_pages_load_successfully()
    {
        $cat = \App\Models\GameCategory::first();
        if ($cat) {
            \App\Models\Game::create([
                'game_category_id' => $cat->id,
                'name' => 'Test Slot Game',
                'slug' => 'test-slot-game',
                'thumbnail' => 'images/games/test.jpg',
                'game_code' => 'TEST_SLOT_01',
                'brand_id' => '194',
                'is_active' => true,
                'is_hot' => true,
            ]);
        }
        \Illuminate\Support\Facades\Cache::forget('home_site_catalog_v2');

        $response = $this->getJson('/');
        $response->assertStatus(200);
        $response->assertSee('Lak44');

        $responsePromotions = $this->getJson('/promotions');
        $responsePromotions->assertStatus(200);
    }

    #[Test]
    public function guest_is_redirected_to_login_when_accessing_protected_routes()
    {
        $response = $this->getJson('/profile');
        $response->assertRedirect(route('login'));

        $responseDeposit = $this->getJson('/deposit');
        $responseDeposit->assertRedirect(route('login'));

        $responseWithdraw = $this->getJson('/withdraw');
        $responseWithdraw->assertRedirect(route('login'));
    }

    #[Test]
    public function player_can_register_login_and_view_profile()
    {
        $regData = [
            'name' => 'New Player',
            'username' => 'testplayer99',
            'phone' => '01799998888',
            'email' => 'testplayer99@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
        ];

        $response = $this->post(route('profile.register'), $regData);
        $response->assertRedirect(route('profile.index'));
        $this->assertDatabaseHas('players', ['username' => 'testplayer99']);

        $player = Player::where('username', 'testplayer99')->first();
        $this->assertNotNull($player);

        $profileRes = $this->actingAs($player, 'player')->getJson(route('profile.index'));
        $profileRes->assertStatus(200);
        $profileRes->assertSee('testplayer99');
    }

    #[Test]
    public function player_can_submit_deposit_and_admin_can_approve()
    {
        $player = Player::first();
        $method = DepositMethod::first();

        $depResponse = $this->actingAs($player, 'player')->post(route('deposit.store'), [
            'deposit_method_id' => $method->id,
            'amount' => 500.00,
            'sender_number' => '01700000000',
            'transaction_id' => 'TRXTEST123',
        ]);
        $depResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('deposit_requests', ['transaction_id' => 'TRXTEST123', 'status' => 'pending']);

        $deposit = DepositRequest::where('transaction_id', 'TRXTEST123')->first();
        $admin = Admin::where('username', 'admin')->first();

        $balanceBefore = (float) $player->fresh()->balance;

        $approveResponse = $this->actingAs($admin, 'admin')->post(route('admin.deposits.approve', $deposit->id), [
            'admin_note' => 'Approved in test',
        ]);
        $approveResponse->assertSessionHasNoErrors();

        $this->assertEquals('approved', $deposit->fresh()->status);
        $this->assertEquals($balanceBefore + 500.00, (float) $player->fresh()->balance);
    }

    #[Test]
    public function player_can_submit_withdrawal_and_admin_can_process()
    {
        Setting::set('mhpay_auto_withdraw_enabled', '0');

        $player = Player::first();
        $player->update([
            'balance' => 2000.00,
            'bet_win_balance' => 2000.00,
            'phone_verified_at' => now(),
            'phone_verified_number' => $player->phone,
            'security_pin' => \Illuminate\Support\Facades\Hash::make('1234'),
        ]);

        WithdrawMethod::firstOrCreate(['name' => 'bKash'], ['min_amount' => 100, 'max_amount' => 25000, 'is_active' => true]);

        $wdResponse = $this->actingAs($player, 'player')->post(route('withdraw.store'), [
            'payment_method' => 'bKash',
            'account_number' => '01700000000',
            'amount' => 500.00,
            'security_pin' => '1234',
        ]);
        $wdResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('withdrawal_requests', ['player_id' => $player->id, 'status' => 'pending']);
        $this->assertEquals(1500.00, (float) $player->fresh()->balance);

        $withdrawal = WithdrawalRequest::where('player_id', $player->id)->first();
        $admin = Admin::where('username', 'admin')->first();

        // Reject and test refund
        $rejectResponse = $this->actingAs($admin, 'admin')->post(route('admin.withdrawals.reject', $withdrawal->id), [
            'admin_note' => 'Rejected test',
        ]);
        $rejectResponse->assertSessionHasNoErrors();
        $this->assertEquals('rejected', $withdrawal->fresh()->status);
        $this->assertEquals(2000.00, (float) $player->fresh()->balance);
    }

    #[Test]
    public function agent_can_process_player_topup()
    {
        $agent = Agent::first();
        $agent->update(['balance' => 5000.00]);
        $player = Player::first();
        $initialBalance = (float) $player->balance;

        $txResponse = $this->actingAs($agent, 'agent')->post(route('agent.transaction.process'), [
            'type' => 'deposit',
            'amount' => 300.00,
            'target_user' => $player->username,
        ]);
        $txResponse->assertSessionHasNoErrors();
        $this->assertEquals($initialBalance + 300.00, (float) $player->fresh()->balance);
    }
}
