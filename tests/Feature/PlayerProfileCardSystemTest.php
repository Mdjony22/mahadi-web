<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Player;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class PlayerProfileCardSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createPlayer()
    {
        return Player::firstOrCreate(
            ['username' => 'card_tester_player'],
            [
                'name' => 'Card System Tester',
                'phone' => '01799001122',
                'email' => 'cardtester@lak44.com',
                'password' => Hash::make('password123'),
                'status' => 'active',
                'referral_code' => 'LAKTESTCARD',
            ]
        );
    }

    #[Test]
    public function test_player_can_view_profile_card_system_page()
    {
        $player = $this->createPlayer();

        $response = $this->actingAs($player, 'player')->getJson(route('profile.index'));
        $response->assertStatus(200);
        $response->assertSee('Section 1 — Funds');
        $response->assertSee('Section 2 — History');
        $response->assertSee('Section 3 — Claims / Rewards');
        $response->assertSee('Section 4 — Profile');
    }

    #[Test]
    public function test_player_can_claim_daily_checkin_reward()
    {
        $player = $this->createPlayer();

        $response = $this->actingAs($player, 'player')->post(route('profile.reward.claim'));
        $response->assertSessionHas('success');
    }

    #[Test]
    public function test_player_can_claim_valid_voucher()
    {
        $player = $this->createPlayer();

        $voucher = Voucher::create([
            'code' => 'CARDTEST50',
            'title' => 'Card Test Bonus 50',
            'amount' => 50.00,
            'max_claims' => 10,
            'claims_count' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($player, 'web')->post(route('profile.voucher.claim'), [
            'voucher_code' => 'CARDTEST50',
        ]);
        $response->assertSessionHas('success');
        $this->assertEquals(1, $voucher->fresh()->claims_count);
    }
}
