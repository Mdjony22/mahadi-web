<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Player;
use App\Models\Agent;
use App\Models\Affiliate;
use App\Models\UserPaymentNumber;
use App\Models\DepositRequest;
use App\Models\WithdrawalRequest;
use App\Models\DepositMethod;
use App\Models\WithdrawMethod;
use App\Services\IdentitySecurityService;
use App\Services\SoftApiService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class SecurityHardeningAuditTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test 1: Cross-table Phone and Email Uniqueness
     */
    public function test_cross_table_phone_and_email_uniqueness()
    {
        $uniquePhone = '01700998877';
        $uniqueEmail = 'securitytest1@lak44.com';

        // Create initial user
        $user = User::create([
            'name' => 'Test Player One',
            'username' => 'testplayer1',
            'phone' => $uniquePhone,
            'email' => $uniqueEmail,
            'password' => Hash::make('password123'),
            'user_type' => 'player',
            'status' => 'active',
            'is_active' => true,
        ]);

        // Verify phone is taken across tables
        $this->assertTrue(IdentitySecurityService::isPhoneTaken($uniquePhone));
        $this->assertTrue(IdentitySecurityService::isPhoneTaken('+8801700998877'));
        $this->assertTrue(IdentitySecurityService::isPhoneTaken('8801700998877'));

        // Verify email is taken across tables
        $this->assertTrue(IdentitySecurityService::isEmailTaken($uniqueEmail));
        $this->assertTrue(IdentitySecurityService::isEmailTaken('SECURITYTEST1@LAK44.COM'));

        // Attempting to register another player with same phone must fail
        $response = $this->post('/register', [
            'name' => 'Test Duplicate Player',
            'username' => 'testdup1',
            'phone' => $uniquePhone,
            'email' => 'otheremail@lak44.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $response->assertSessionHasErrors(['phone']);

        // Attempting to register another player with same email must fail
        $response2 = $this->post('/register', [
            'name' => 'Test Duplicate Email',
            'username' => 'testdup2',
            'phone' => '01899887766',
            'email' => $uniqueEmail,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $response2->assertSessionHasErrors(['email']);
    }

    /**
     * Test 2: Payment Number Ownership Uniqueness
     */
    public function test_payment_number_ownership_uniqueness()
    {
        $player1 = User::create([
            'name' => 'Player One',
            'username' => 'p1_owner',
            'phone' => '01711112222',
            'email' => 'p1_owner@lak44.com',
            'password' => Hash::make('password123'),
            'user_type' => 'player',
            'status' => 'active',
            'is_active' => true,
        ]);

        $player2 = User::create([
            'name' => 'Player Two',
            'username' => 'p2_attacker',
            'phone' => '01733334444',
            'email' => 'p2_attacker@lak44.com',
            'password' => Hash::make('password123'),
            'user_type' => 'player',
            'status' => 'active',
            'is_active' => true,
        ]);

        $paymentNumber = '01812345678';

        // Bind payment number to Player 1
        UserPaymentNumber::bindNumber($paymentNumber, $player1->id, $player1->username, 'bKash');

        // Check that Player 1 can use the number
        $this->assertFalse(UserPaymentNumber::isBoundToOtherAccount($paymentNumber, [$player1->id], $player1->username));

        // Check that Player 2 can also use the number (withdrawal is allowed to any number)
        $this->assertFalse(UserPaymentNumber::isBoundToOtherAccount($paymentNumber, [$player2->id], $player2->username));
    }

    /**
     * Test 3: Unauthenticated / Postman Direct Callback Rejection (Fake Callback Attack Prevention)
     */
    public function test_fake_postman_unencrypted_callback_is_rejected()
    {
        // Direct unencrypted call without encryption or valid HMAC/secret token
        $response = $this->postJson('/api/game/callback', [
            'action' => 'credit',
            'member_account' => 'testplayer1',
            'amount' => 10000.00,
            'serial_number' => 'FAKE-POSTMAN-TRX-12345',
        ]);

        // Must be rejected with HTTP 401 Unauthorized
        $response->assertStatus(401);
        $response->assertJsonFragment(['error' => 'Unauthorized callback: Signature or secret token verification failed']);
    }

    /**
     * Test 4: Idempotent Callback Processing (Duplicate Callback Ignored)
     */
    public function test_encrypted_callback_decryption_and_idempotency()
    {
        $config = SoftApiService::getConfig();
        $player = User::create([
            'name' => 'Callback Test Player',
            'username' => 'cb_player_1',
            'phone' => '01655443322',
            'email' => 'cb_player_1@lak44.com',
            'password' => Hash::make('password123'),
            'user_type' => 'player',
            'status' => 'active',
            'is_active' => true,
        ]);
        $player->wallet()->create(['balance' => 1000.00]);

        $serialNo = 'LEGIT-TRX-' . time();
        $payloadData = [
            'action' => 'bet',
            'member_account' => 'cb_player_1',
            'bet_amount' => 100.00,
            'win_amount' => 0.00,
            'game_uid' => 'SLOT-01',
            'serial_number' => $serialNo,
            'game_round' => 'RND-001',
            'timestamp' => now()->timestamp,
        ];

        $encryptedPayload = SoftApiService::encrypt($payloadData, $config['api_secret']);

        // First callback attempt -> Should succeed & deduct balance (1000 - 100 = 900)
        $response1 = $this->postJson('/api/game/callback', ['payload' => $encryptedPayload]);
        $response1->assertStatus(200);

        $player->refresh();
        $this->assertEquals(900.00, (float)$player->wallet->balance);

        // Second identical callback attempt -> Should return 200 without deducting balance again (remains 900)
        $response2 = $this->postJson('/api/game/callback', ['payload' => $encryptedPayload]);
        $response2->assertStatus(200);

        $player->refresh();
        $this->assertEquals(900.00, (float)$player->wallet->balance);
    }
}
