<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\DepositMethod;
use App\Models\DepositRequest;
use App\Models\GatewayTransaction;
use App\Models\Player;
use App\Models\Setting;
use App\Models\WithdrawalRequest;
use App\Models\WithdrawMethod;
use App\Services\MhPay\MhPayConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * MHPay automatic deposit / withdrawal integration (gateway responses are faked; no real network).
 */
class AutoPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://gw.test/api/v1';
    private const KEY = 'mhpay_branch_testkey000000000001';
    private const SECRET = 'whsec_test_000000000000000000001';

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set(MhPayConfig::KEY_BASE_URL, self::BASE);
        Setting::set(MhPayConfig::KEY_ORIGIN, 'https://lak44.test');
        MhPayConfig::storeSecret(MhPayConfig::KEY_API_KEY, self::KEY);
        MhPayConfig::storeSecret(MhPayConfig::KEY_WEBHOOK_SECRET, self::SECRET);
        Setting::set(MhPayConfig::KEY_DEPOSIT_MIN, '100');
        Setting::set(MhPayConfig::KEY_DEPOSIT_MAX, '50000');
        Setting::set('deposit_bonus_percentage', '0');
        config(['app.url' => 'https://lak44.test']);
    }

    private function automatic(): void
    {
        Setting::set(MhPayConfig::KEY_MANUAL_ENABLED, '0');
    }

    private function player(float $balance = 0, bool $phoneVerified = true): Player
    {
        $p = Player::create([
            'name' => 'Gw Player', 'username' => 'gwplayer' . random_int(100, 999), 'phone' => '017' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'email' => 'gw' . random_int(1000, 9999) . '@example.test', 'password' => Hash::make('secret123'),
            'status' => 'active', 'is_active' => true, 'balance' => $balance,
        ]);
        // Only bet-win balance is withdrawable (existing business rule)
        $p->forceFill(['bet_win_balance' => $balance])->save();
        if ($phoneVerified) {
            $p->forceFill(['phone_verified_at' => now(), 'phone_verified_number' => $p->phone])->save();
        }
        return $p;
    }

    private function fakeCreate(string $uuid = 'trk-uuid-1'): void
    {
        Http::fake([
            self::BASE . '/payment/create' => Http::response(['success' => true, 'statusCode' => 201, 'data' => [
                'trackingUuid' => $uuid, 'checkoutUrl' => 'https://pay.mhpaybd.com/checkout/' . $uuid,
                'status' => 'PENDING', 'expiresAt' => now()->addMinutes(15)->toIso8601String(),
            ]], 201),
        ]);
    }

    /** Shape of GET /payment/verify/:trackingUuid from the documentation. */
    private function verifyBody(GatewayTransaction $tx, string $status, float|string $amount): array
    {
        return ['success' => true, 'statusCode' => 200, 'data' => [
            'trackingUuid' => $tx->tracking_uuid, 'externalOrderId' => $tx->reference, 'amount' => $amount,
            'currency' => 'BDT', 'status' => $status,
            'isCompleted' => $status === 'SUCCESS', 'isPending' => $status === 'PENDING', 'isExpired' => $status === 'EXPIRE',
            'transaction' => $status === 'PENDING' ? null : [
                'trxId' => 'tx-1', 'trxUuid' => $tx->tracking_uuid, 'gatewayCode' => 'BKASH',
                'customerTrxId' => 'DKT36IFRGL', 'status' => $status, 'verifiedAt' => '2026-12-04 10:05:12',
            ],
        ]];
    }

    private function postWebhook(string $body, array $headers)
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $server['HTTP_' . strtoupper(str_replace('-', '_', $k))] = $v;
        }
        return $this->call('POST', '/api/payment/mhpay/webhook', [], [], [], $server, $body);
    }

    private function v2Headers(string $body, string $deliveryId, string $event, string $secret = self::SECRET, ?int $t = null): array
    {
        $t = $t ?? time();
        return [
            'X-MHPAY-Event' => $event,
            'X-MHPAY-Delivery' => $deliveryId,
            'X-MHPAY-Signature' => 'sha256=' . hash_hmac('sha256', $body, $secret),
            'X-MHPAY-Signature-V2' => "t={$t},v1=" . hash_hmac('sha256', "{$t}.{$deliveryId}.{$body}", $secret),
        ];
    }

    private function createSession(Player $p, float $amount = 500): GatewayTransaction
    {
        $this->fakeCreate();
        $this->actingAs($p, 'player')->postJson('/api/player/auto-deposit/create', ['amount' => $amount])->assertOk();
        return GatewayTransaction::where('player_id', $p->id)->latest('id')->firstOrFail();
    }

    /* ---------------- Mode switch ---------------- */

    public function test_manual_mode_is_default_and_unchanged(): void
    {
        DepositMethod::create(['name' => 'bKash', 'account_number' => '01700000000', 'type' => 'Agent', 'is_active' => true]);
        $p = $this->player();

        $res = $this->actingAs($p, 'player')->getJson('/api/player/deposit-data')->assertOk();
        $this->assertSame('manual', $res->json('payment_mode'));
        $this->assertCount(1, $res->json('methods'));

        $this->actingAs($p, 'player')->postJson('/api/player/auto-deposit/create', ['amount' => 500])->assertStatus(403);
        Http::assertNothingSent();
    }

    public function test_automatic_mode_hides_manual_methods_and_blocks_manual_submit(): void
    {
        $method = DepositMethod::create(['name' => 'bKash', 'account_number' => '01700000000', 'type' => 'Agent', 'is_active' => true]);
        WithdrawMethod::create(['name' => 'bKash', 'min_amount' => 100, 'max_amount' => 25000, 'is_active' => true]);
        Http::fake([
            self::BASE . '/payment/withdraw/methods' => Http::response(['success' => true, 'data' => ['methods' => []]]),
            self::BASE . '/payment/gateways' => Http::response(['success' => true, 'statusCode' => 200, 'data' => []]),
        ]);
        $this->automatic();
        $p = $this->player(1000);

        $dep = $this->actingAs($p, 'player')->getJson('/api/player/deposit-data')->assertOk();
        $this->assertSame('automatic', $dep->json('payment_mode'));
        $this->assertCount(0, $dep->json('methods'));
        $this->assertStringNotContainsString(self::KEY, $dep->getContent());

        $wd = $this->actingAs($p, 'player')->getJson('/api/player/withdraw-data')->assertOk();
        $this->assertSame('automatic', $wd->json('payment_mode'));
        $this->assertStringNotContainsString(self::KEY, $wd->getContent());

        $this->actingAs($p, 'player')->postJson('/api/player/deposit/submit', [
            'deposit_method_id' => $method->id, 'amount' => 500, 'transaction_id' => 'MANUAL1',
        ])->assertStatus(403);
        $this->actingAs($p, 'player')->postJson('/api/player/withdraw/submit', [
            'payment_method' => 'bKash', 'account_number' => '01712345678', 'amount' => 200,
        ])->assertStatus(403);
        $this->assertDatabaseCount('deposit_requests', 0);
        $this->assertDatabaseCount('withdrawal_requests', 0);
    }

    /* ---------------- Deposits ---------------- */

    public function test_deposit_session_is_created_with_documented_payload_and_headers(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);

        $this->assertSame('pending', $tx->status);
        $this->assertSame('trk-uuid-1', $tx->tracking_uuid);
        Http::assertSent(function (HttpRequest $r) use ($tx) {
            return $r->url() === self::BASE . '/payment/create'
                && $r->hasHeader('Authorization', 'Bearer ' . self::KEY)
                && $r->hasHeader('X-Domain', 'https://lak44.test')
                && $r->hasHeader('Content-Type', 'application/json')
                && $r['amount'] == 500 && !isset($r['currency'])
                && $r['externalOrderId'] === $tx->reference
                && $r['callbackUrl'] === 'https://lak44.test/api/payment/mhpay/webhook'
                && str_contains($r['redirectUrl'], $tx->reference)
                && $r['cancelUrl'] === $r['redirectUrl']
                && $r['expiryMinutes'] === 15;
        });
        $this->assertEquals(0, (float) $p->fresh()->balance); // nothing credited at creation
    }

    public function test_verified_success_credits_exactly_once(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);

        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'SUCCESS', 500))]);

        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")->assertOk()->assertJson(['status' => 'success']);
        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")->assertOk();
        Artisan::call('mhpay:reconcile');

        $this->assertEquals(500.00, (float) $p->fresh()->balance);
        $this->assertSame(1, DepositRequest::where('transaction_id', 'MHPAY-trk-uuid-1')->where('status', 'approved')->count());
        $this->assertSame('success', $tx->fresh()->status);
    }

    public function test_pending_and_inconsistent_success_responses_do_not_credit(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);

        $inconsistent = $this->verifyBody($tx, 'SUCCESS', 500);
        $inconsistent['data']['isCompleted'] = false;
        Http::fake([self::BASE . '/payment/verify/*' => Http::sequence()
            ->push($this->verifyBody($tx, 'PENDING', 500))
            ->push($inconsistent)]);

        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")->assertJson(['status' => 'pending']);
        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")->assertJson(['status' => 'pending']);
        $this->assertEquals(0, (float) $p->fresh()->balance);
    }

    public function test_numeric_string_amount_from_postgres_is_accepted_and_trx_fields_mapped(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'SUCCESS', '500.00'))]);

        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")->assertJson(['status' => 'success']);

        $tx->refresh();
        $this->assertEquals(500.00, (float) $p->fresh()->balance);
        $this->assertSame('DKT36IFRGL', $tx->customer_trx_id);
        $this->assertSame('tx-1', $tx->gateway_transaction_id);
        $this->assertSame('BKASH', $tx->method_name);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/payment/verify/') && $r->hasHeader('X-Domain', 'https://lak44.test'));
    }

    public function test_expired_session_is_closed_without_credit(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'EXPIRE', 500))]);

        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")->assertJson(['status' => 'expired']);
        $this->assertEquals(0, (float) $p->fresh()->balance);
    }

    public function test_amount_mismatch_is_not_credited(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);

        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'SUCCESS', 50))]);
        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")->assertJson(['status' => 'needs_review']);
        $this->assertEquals(0, (float) $p->fresh()->balance);
    }

    public function test_player_cannot_verify_someone_elses_session(): void
    {
        $this->automatic();
        $owner = $this->player();
        $tx = $this->createSession($owner);
        $other = $this->player();

        $this->actingAs($other, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")->assertStatus(404);
    }

    public function test_cancelled_session_is_closed_without_credit(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'CANCEL', 500))]);

        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")->assertJson(['status' => 'cancelled']);
        $this->assertEquals(0, (float) $p->fresh()->balance);
    }

    /* ---------------- Webhook ---------------- */

    public function test_webhook_with_bad_signature_is_rejected(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p);
        $body = json_encode(['event' => 'payment.success', 'data' => ['trackingUuid' => $tx->tracking_uuid, 'status' => 'SUCCESS', 'amount' => 500]]);

        $this->call('POST', '/api/payment/mhpay/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_MHPAY_SIGNATURE' => 'sha256=deadbeef'], $body)->assertStatus(401);
        $this->assertEquals(0, (float) $p->fresh()->balance);
    }

    public function test_v2_signed_webhook_triggers_server_side_verification(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'SUCCESS', 500))]);

        $body = json_encode(['id' => 'd-1', 'event' => 'payment.success', 'timestamp' => now()->toIso8601String(), 'data' => ['trackingUuid' => $tx->tracking_uuid, 'amount' => 999999, 'status' => 'SUCCESS']]);

        $this->postWebhook($body, $this->v2Headers($body, 'd-1', 'payment.success'))->assertOk();
        $this->postWebhook($body, $this->v2Headers($body, 'd-1', 'payment.success'))->assertOk(); // duplicate delivery

        // Credited the verified 500 once, not the 999999 in the webhook body
        $this->assertEquals(500.00, (float) $p->fresh()->balance);
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/payment/verify/' . $tx->tracking_uuid));
    }

    public function test_v2_webhook_with_valid_v1_but_bad_or_stale_v2_is_rejected(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'SUCCESS', 500))]);
        $body = json_encode(['id' => 'd-2', 'event' => 'payment.success', 'data' => ['trackingUuid' => $tx->tracking_uuid]]);

        $stale = $this->v2Headers($body, 'd-2', 'payment.success', self::SECRET, time() - 301);
        $this->postWebhook($body, $stale)->assertStatus(401);

        $wrongDelivery = $this->v2Headers($body, 'd-2', 'payment.success');
        $wrongDelivery['X-MHPAY-Delivery'] = 'd-other';
        $this->postWebhook($body, $wrongDelivery)->assertStatus(401);

        $this->assertEquals(0, (float) $p->fresh()->balance);
    }

    public function test_webhook_is_rejected_when_no_secret_is_configured(): void
    {
        $this->automatic();
        MhPayConfig::storeSecret(MhPayConfig::KEY_WEBHOOK_SECRET, '');
        $body = json_encode(['event' => 'payment.success', 'data' => []]);
        // Signed with the API key: no longer accepted as a fallback secret
        $this->postWebhook($body, ['X-MHPAY-Signature' => 'sha256=' . hash_hmac('sha256', $body, self::KEY)])->assertStatus(401);
    }

    public function test_v1_signed_test_ping_is_acknowledged_without_processing(): void
    {
        Http::fake();
        $body = json_encode(['event' => 'payment.test_ping', 'data' => ['testMode' => true]]);
        $this->postWebhook($body, ['X-MHPAY-Event' => 'payment.test_ping', 'X-MHPAY-Signature' => 'sha256=' . hash_hmac('sha256', $body, self::SECRET)])
            ->assertOk()->assertJson(['received' => true]);
        Http::assertNothingSent();
    }

    /* ---------------- Withdrawals ---------------- */

    private function fakeMethods(array $extra = []): void
    {
        Http::fake(array_merge([
            self::BASE . '/payment/withdraw/methods' => Http::response(['success' => true, 'data' => ['methods' => [[
                'code' => 'BKASH', 'name' => 'bKash Wallet', 'minAmount' => 10, 'maxAmount' => 100000, 'currency' => 'BDT',
                'requiredFields' => [
                    ['key' => 'account_number', 'label' => 'bKash Number', 'type' => 'tel', 'required' => true],
                    ['key' => 'account_type', 'label' => 'Account Type', 'type' => 'text', 'required' => true],
                ],
            ]]]]),
        ], $extra));
    }

    private function withdrawPayload(float $amount = 100): array
    {
        return ['method_code' => 'BKASH', 'amount' => $amount, 'account_details' => ['account_number' => '01711223344', 'account_type' => 'Personal', 'injected' => 'x']];
    }

    public function test_withdraw_submits_documented_payload_and_deducts_once(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $p->forceFill(['non_withdrawable_balance' => 0, 'required_turnover' => 0])->save();
        $this->fakeMethods([self::BASE . '/payment/withdraw/create' => Http::response(['success' => true, 'statusCode' => 201, 'data' => [
            'requestRef' => 'WD-20261201-A1B2C3D4', 'amount' => 100, 'totalDeduction' => 105, 'status' => 'PENDING',
        ]], 201)]);

        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();

        $tx = GatewayTransaction::where('type', 'withdraw')->firstOrFail();
        $this->assertSame('pending', $tx->status);
        $this->assertSame('WD-20261201-A1B2C3D4', $tx->request_ref);
        $this->assertEquals(900.00, (float) $p->fresh()->balance);
        $this->assertSame('pending', WithdrawalRequest::find($tx->withdrawal_request_id)->status);

        Http::assertSent(function (HttpRequest $r) use ($tx) {
            return $r->url() === self::BASE . '/payment/withdraw/create'
                && $r->hasHeader('Authorization', 'Bearer ' . self::KEY)
                && $r->hasHeader('X-Domain', 'https://lak44.test')
                && !$r->hasHeader('X-MHPAY-Signature') && !$r->hasHeader('X-MHPAY-Request-Id') // signing OFF => no signature headers
                && $r['methodCode'] === 'BKASH' && $r['referenceId'] === $tx->reference
                && $r['idempotencyKey'] === $tx->reference
                && $r['callbackUrl'] === 'https://lak44.test/api/payment/mhpay/webhook' // on the Branch domain
                && (array) $r['accountDetails'] == ['account_number' => '01711223344', 'account_type' => 'Personal']; // undocumented field dropped
        });
    }

    public function test_withdraw_method_logo_url_is_passed_only_when_http_or_https(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        Http::fake([self::BASE . '/payment/withdraw/methods' => Http::response(['success' => true, 'data' => ['methods' => [
            ['code' => 'BKASH', 'name' => 'bKash Wallet', 'logoUrl' => 'https://merchant.mhpaybd.com/payments/bkash.png', 'minAmount' => 10, 'maxAmount' => 100000, 'requiredFields' => []],
            ['code' => 'NAGAD', 'name' => 'Nagad', 'logoUrl' => 'javascript:alert(1)', 'minAmount' => 10, 'maxAmount' => 100000, 'requiredFields' => []],
            ['code' => 'ROCKET', 'name' => 'Rocket', 'logoUrl' => null, 'minAmount' => 10, 'maxAmount' => 100000, 'requiredFields' => []],
        ]]])]);

        $methods = collect($this->actingAs($p, 'player')->getJson('/api/player/withdraw-data')->assertOk()->json('auto_withdraw_methods'))->keyBy('code');
        $this->assertSame('https://merchant.mhpaybd.com/payments/bkash.png', $methods['BKASH']['logoUrl']);
        $this->assertNull($methods['NAGAD']['logoUrl']);
        $this->assertNull($methods['ROCKET']['logoUrl']);
    }

    public function test_withdraw_method_logos_in_any_image_format_are_kept_or_safely_resolved(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $svgData = 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg"/>');
        $logos = [
            'PNG' => 'https://merchant.mhpaybd.com/payments/bkash.png',
            'JPG' => 'https://merchant.mhpaybd.com/payments/nagad.jpg',
            'JPEG' => 'https://merchant.mhpaybd.com/payments/rocket.JPEG',
            'WEBP' => 'https://merchant.mhpaybd.com/payments/upay.webp',
            'SVG' => 'https://merchant.mhpaybd.com/payments/cellfin.svg?v=2',
            'NOEXT' => 'https://cdn.example.com/logo/12345',
            'SPACE' => 'https://merchant.mhpaybd.com/payments/sure cash.png',
            'PROTO' => '//merchant.mhpaybd.com/payments/tap.gif',
            'REL' => '/payments/okwallet.avif',
            'DATA' => $svgData,
            'DATAHTML' => 'data:text/html;base64,PHNjcmlwdD4=',
            'QUOTE' => 'https://x.test/a.png" onerror="alert(1)',
            'FTP' => 'ftp://x.test/a.png',
        ];
        $methods = [];
        foreach ($logos as $code => $url) {
            $methods[] = ['code' => $code, 'name' => $code, 'logoUrl' => $url, 'minAmount' => 10, 'maxAmount' => 100000, 'requiredFields' => []];
        }
        $methods[] = ['code' => 'ALTKEY', 'name' => 'Alt', 'logo' => 'https://merchant.mhpaybd.com/payments/alt.webp', 'minAmount' => 10, 'maxAmount' => 100000, 'requiredFields' => []];
        Http::fake([self::BASE . '/payment/withdraw/methods' => Http::response(['success' => true, 'data' => ['methods' => $methods]])]);

        $got = collect($this->actingAs($p, 'player')->getJson('/api/player/withdraw-data')->assertOk()->json('auto_withdraw_methods'))->pluck('logoUrl', 'code');

        foreach (['PNG', 'JPG', 'JPEG', 'WEBP', 'SVG', 'NOEXT'] as $code) {
            $this->assertSame($logos[$code], $got[$code], "$code logo must be passed unchanged");
        }
        $this->assertSame('https://merchant.mhpaybd.com/payments/sure%20cash.png', $got['SPACE']);
        $this->assertSame('https://merchant.mhpaybd.com/payments/tap.gif', $got['PROTO']);
        $this->assertSame('https://gw.test/payments/okwallet.avif', $got['REL']); // relative => gateway host
        $this->assertSame($svgData, $got['DATA']);
        $this->assertSame('https://merchant.mhpaybd.com/payments/alt.webp', $got['ALTKEY']);
        $this->assertNull($got['DATAHTML']);
        $this->assertNull($got['QUOTE']);
        $this->assertNull($got['FTP']);
    }

    public function test_recent_auto_payments_are_the_latest_five_newest_first(): void
    {
        $this->automatic();
        $p = $this->player();
        $other = $this->player();
        foreach (range(1, 7) as $i) {
            GatewayTransaction::create([
                'type' => 'deposit', 'player_id' => $p->id, 'reference' => "LKDREC{$i}", 'amount' => 100 * $i,
                'currency' => 'BDT', 'status' => 'success',
            ])->forceFill(['created_at' => now()->subMinutes(10 * (8 - $i))])->save(); // LKDREC7 is the newest
        }
        GatewayTransaction::create(['type' => 'deposit', 'player_id' => $other->id, 'reference' => 'LKDOTHER', 'amount' => 999, 'currency' => 'BDT', 'status' => 'success']);
        GatewayTransaction::create(['type' => 'withdraw', 'player_id' => $p->id, 'reference' => 'LKWNOTDEP', 'amount' => 50, 'currency' => 'BDT', 'status' => 'pending']);

        $recent = $this->actingAs($p, 'player')->getJson('/api/player/deposit-data')->assertOk()->json('auto_deposit.recent');

        $this->assertSame(['LKDREC7', 'LKDREC6', 'LKDREC5', 'LKDREC4', 'LKDREC3'], array_column($recent, 'reference'));
        $this->assertArrayHasKey('created_at', $recent[0]);
    }

    public function test_player_messages_follow_the_selected_language_only(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'CANCEL', 500))]);

        $en = $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify", [], ['X-Locale' => 'en'])->json('message');
        $this->assertSame('Payment cancelled.', $en);

        $bn = $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify", [], ['X-Locale' => 'bn'])->json('message');
        $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $bn); // Bangla only, no English duplicate

        $default = $this->actingAs($p, 'player')->postJson('/api/player/auto-deposit/create', ['amount' => 5])->json('message');
        $this->assertDoesNotMatchRegularExpression('/[A-Za-z]{3,}/', $default); // default Bangla
        $this->assertSame('Amount must be between ৳100 and ৳50000.', $this->actingAs($p, 'player')->postJson('/api/player/auto-deposit/create', ['amount' => 5], ['X-Locale' => 'en'])->json('message'));
    }

    public function test_payout_callback_url_is_omitted_when_not_on_branch_domain(): void
    {
        $this->automatic();
        config(['app.url' => 'https://other-host.example']);
        $p = $this->player(1000);
        $this->fakeMethods([self::BASE . '/payment/withdraw/create' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-CB-1', 'status' => 'PENDING']], 201)]);

        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/withdraw/create') && !isset($r['callbackUrl']));
    }

    public function test_signed_payout_request_matches_documented_hmac(): void
    {
        $this->automatic();
        Setting::set(MhPayConfig::KEY_SIGN_WITHDRAW, '1');
        MhPayConfig::storeSecret(MhPayConfig::KEY_BRANCH_WEBHOOK_SECRET, 'whsec_br_branch_secret_1');
        $p = $this->player(1000);
        $this->fakeMethods([self::BASE . '/payment/withdraw/create' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-SIG-1', 'status' => 'PENDING_REVIEW']], 201)]);

        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();

        Http::assertSent(function (HttpRequest $r) {
            if (!str_ends_with($r->url(), '/withdraw/create')) {
                return false;
            }
            $ts = $r->header('X-MHPAY-Timestamp')[0] ?? '';
            $id = $r->header('X-MHPAY-Request-Id')[0] ?? '';
            $expected = 'sha256=' . hash_hmac('sha256', $ts . '.' . $id . '.' . $r->body(), 'whsec_br_branch_secret_1'); // Branch secret preferred
            return ctype_digit($ts) && abs(time() - (int) $ts) < 60 && $id !== ''
                && ($r->header('X-MHPAY-Signature')[0] ?? '') === $expected;
        });
        $this->assertSame('pending', GatewayTransaction::where('type', 'withdraw')->firstOrFail()->status);
    }

    public function test_concurrent_conflict_409_keeps_deduction_and_retries_but_duplicate_reference_needs_review(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $this->fakeMethods([self::BASE . '/payment/withdraw/create' => Http::sequence()
            ->push(['success' => false, 'statusCode' => 409, 'errorCode' => 'CONCURRENT_BALANCE_CONFLICT', 'message' => 'retry'], 409)
            ->push(['success' => false, 'statusCode' => 409, 'errorCode' => 'DUPLICATE_REFERENCE', 'message' => 'dup'], 409)]);

        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();
        $tx = GatewayTransaction::where('type', 'withdraw')->firstOrFail();
        $this->assertSame('submit_unknown', $tx->status);
        $this->assertEquals(900.00, (float) $p->fresh()->balance);

        $tx->forceFill(['last_checked_at' => now()->subMinutes(2)])->save();
        Artisan::call('mhpay:reconcile');
        $this->assertSame('needs_review', $tx->fresh()->status);
        $this->assertEquals(900.00, (float) $p->fresh()->balance); // never auto-refunded when the payout may exist
    }

    public function test_signed_withdraw_completed_webhook_triggers_status_poll(): void
    {
        $this->automatic();
        MhPayConfig::storeSecret(MhPayConfig::KEY_BRANCH_WEBHOOK_SECRET, 'whsec_br_branch_secret_1');
        $p = $this->player(1000);
        $this->fakeMethods([
            self::BASE . '/payment/withdraw/create' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-WH-1', 'status' => 'PENDING_REVIEW']], 201),
            self::BASE . '/payment/withdraw/status/*' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-WH-1', 'status' => 'COMPLETED', 'settlementReference' => 'BKASH-TRX-1']]),
        ]);
        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();
        $tx = GatewayTransaction::where('type', 'withdraw')->firstOrFail();
        $this->assertSame('pending', $tx->status);
        $this->assertSame('PENDING_REVIEW', $tx->gateway_status);

        $body = json_encode(['id' => 'w-1', 'event' => 'withdraw.completed', 'data' => ['requestRef' => 'WD-WH-1', 'referenceId' => $tx->reference, 'status' => 'COMPLETED']]);
        // Withdrawal events to the Branch URL are signed with the Branch secret
        $this->postWebhook($body, $this->v2Headers($body, 'w-1', 'withdraw.completed', 'whsec_br_branch_secret_1'))->assertOk();

        $this->assertSame('success', $tx->fresh()->status);
        $this->assertSame('approved', WithdrawalRequest::find($tx->withdrawal_request_id)->status);
        $this->assertEquals(900.00, (float) $p->fresh()->balance);
    }

    public function test_withdraw_page_shows_live_gateway_stage(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $this->fakeMethods([
            self::BASE . '/payment/withdraw/create' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-ST-1', 'status' => 'PENDING_REVIEW']], 201),
            self::BASE . '/payment/withdraw/status/*' => Http::sequence()
                ->push(['success' => true, 'data' => ['requestRef' => 'WD-ST-1', 'status' => 'PENDING']])
                ->push(['success' => true, 'data' => ['requestRef' => 'WD-ST-1', 'status' => 'CLAIMED']])
                ->push(['success' => true, 'data' => ['requestRef' => 'WD-ST-1', 'status' => 'PENDING']]) // returned
                ->push(['success' => true, 'data' => ['requestRef' => 'WD-ST-1', 'status' => 'COMPLETED']]),
        ]);
        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();

        $stage = function () use ($p) {
            return $this->actingAs($p, 'player')->getJson('/api/player/withdraw-data')->assertOk()->json('withdrawals.0.auto_status');
        };
        $poll = function () {
            GatewayTransaction::query()->update(['last_checked_at' => now()->subMinutes(2)]);
            Artisan::call('mhpay:reconcile');
        };

        $this->assertSame('REVIEW', $stage());
        $poll();
        $this->assertSame('PENDING', $stage());
        $poll();
        $this->assertSame('RECEIVE', $stage());
        $poll();
        $this->assertSame('PENDING', $stage());
        $poll();
        $this->assertSame('COMPLETED', $stage());
    }

    public function test_withdraw_page_shows_rejected_stage_and_manual_rows_have_no_stage(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $this->fakeMethods([
            self::BASE . '/payment/withdraw/create' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-RJ-1', 'status' => 'PENDING_REVIEW']], 201),
            self::BASE . '/payment/withdraw/status/*' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-RJ-1', 'status' => 'REJECTED']]),
        ]);
        WithdrawalRequest::create(['user_id' => $p->id, 'player_id' => $p->id, 'payment_method' => 'bKash', 'account_number' => '01711111111', 'amount' => 50, 'status' => 'approved']);
        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();
        GatewayTransaction::query()->update(['last_checked_at' => now()->subMinutes(2)]);
        Artisan::call('mhpay:reconcile');

        $rows = collect($this->actingAs($p, 'player')->getJson('/api/player/withdraw-data')->assertOk()->json('withdrawals'));
        $this->assertSame('REJECTED', $rows->firstWhere('payment_method', 'MHPay - bKash Wallet')['auto_status']);
        $this->assertNull($rows->firstWhere('payment_method', 'bKash')['auto_status']);
    }

    public function test_claimed_payout_stays_pending(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $this->fakeMethods([
            self::BASE . '/payment/withdraw/create' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-CL-1', 'status' => 'PENDING']], 201),
            self::BASE . '/payment/withdraw/status/*' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-CL-1', 'status' => 'CLAIMED']]),
        ]);
        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();
        GatewayTransaction::query()->update(['last_checked_at' => now()->subMinutes(2)]);
        Artisan::call('mhpay:reconcile');

        $tx = GatewayTransaction::where('type', 'withdraw')->firstOrFail();
        $this->assertSame('pending', $tx->status);
        $this->assertSame('CLAIMED', $tx->gateway_status);
        $this->assertEquals(900.00, (float) $p->fresh()->balance);
    }

    public function test_rejected_payout_is_refunded(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $this->fakeMethods([self::BASE . '/payment/withdraw/create' => Http::response(['success' => false, 'statusCode' => 400, 'errorCode' => 'INSUFFICIENT_BALANCE', 'message' => 'Insufficient merchant balance'], 400)]);

        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertStatus(422);

        $tx = GatewayTransaction::where('type', 'withdraw')->firstOrFail();
        $this->assertSame('failed', $tx->status);
        $this->assertEquals(1000.00, (float) $p->fresh()->balance);
        $this->assertSame('rejected', WithdrawalRequest::find($tx->withdrawal_request_id)->status);
    }

    public function test_timeout_keeps_deduction_and_retries_with_same_idempotency_key(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $this->fakeMethods([self::BASE . '/payment/withdraw/create' => Http::sequence()
            ->push(['message' => 'upstream error'], 503)
            ->push(['success' => true, 'data' => ['requestRef' => 'WD-RETRY-1', 'status' => 'PENDING', 'amount' => 100]], 201)]);

        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();
        $tx = GatewayTransaction::where('type', 'withdraw')->firstOrFail();
        $this->assertSame('submit_unknown', $tx->status);
        $this->assertEquals(900.00, (float) $p->fresh()->balance); // not refunded on unknown outcome

        $tx->forceFill(['last_checked_at' => now()->subMinutes(2)])->save();
        Artisan::call('mhpay:reconcile');

        $this->assertSame('pending', $tx->fresh()->status);
        $this->assertSame('WD-RETRY-1', $tx->fresh()->request_ref);
        $keys = collect(Http::recorded())->map(fn ($pair) => $pair[0])->filter(fn ($r) => str_ends_with($r->url(), '/withdraw/create'))->map(fn ($r) => $r['idempotencyKey'])->unique();
        $this->assertCount(1, $keys);
    }

    public function test_payout_status_poll_completes_or_refunds(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $this->fakeMethods([
            self::BASE . '/payment/withdraw/create' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-POLL-1', 'status' => 'PENDING']], 201),
            self::BASE . '/payment/withdraw/status/*' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-POLL-1', 'status' => 'REJECTED', 'rejectionReason' => 'Account number could not be confirmed']]),
        ]);
        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();
        $this->assertEquals(900.00, (float) $p->fresh()->balance);

        GatewayTransaction::query()->update(['last_checked_at' => now()->subMinutes(2)]);
        Artisan::call('mhpay:reconcile');
        Artisan::call('mhpay:reconcile'); // idempotent

        $this->assertEquals(1000.00, (float) $p->fresh()->balance);
        $this->assertSame(1, \App\Models\Transaction::where('type', 'refund')->count());
    }

    public function test_withdraw_cannot_exceed_withdrawable_balance(): void
    {
        $this->automatic();
        $p = $this->player(50);
        $this->fakeMethods();
        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload(100))->assertStatus(422);
        $this->assertEquals(50.00, (float) $p->fresh()->balance);
        $this->assertDatabaseCount('gateway_transactions', 0);
    }

    public function test_admin_cannot_manually_approve_or_reject_gateway_payout(): void
    {
        $this->automatic();
        $p = $this->player(1000);
        $this->fakeMethods([self::BASE . '/payment/withdraw/create' => Http::response(['success' => true, 'data' => ['requestRef' => 'WD-ADM-1', 'status' => 'PENDING']], 201)]);
        $this->actingAs($p, 'player')->postJson('/api/player/auto-withdraw/submit', $this->withdrawPayload())->assertOk();
        $wid = GatewayTransaction::firstOrFail()->withdrawal_request_id;

        $admin = Admin::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Super Admin', 'email' => 'admin@example.com', 'phone' => '01700000000', 'password' => \Illuminate\Support\Facades\Hash::make('password'), 'role' => 'superadmin', 'status' => 'active', 'is_active' => true]
        );
        $this->actingAs($admin, 'admin')->post("/admin/withdrawals/{$wid}/reject", ['admin_note' => 'x']);

        $this->assertSame('pending', WithdrawalRequest::find($wid)->status);
        $this->assertEquals(900.00, (float) $p->fresh()->balance);
    }

    /* ---------------- Admin config ---------------- */

    public function test_admin_page_never_shows_raw_secrets_and_can_switch_mode(): void
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Super Admin', 'email' => 'admin@example.com', 'phone' => '01700000000', 'password' => \Illuminate\Support\Facades\Hash::make('password'), 'role' => 'superadmin', 'status' => 'active', 'is_active' => true]
        );

        $page = $this->actingAs($admin, 'admin')->get('/admin/payment-gateway')->assertOk();
        $this->assertStringNotContainsString(self::KEY, $page->getContent());
        $this->assertStringNotContainsString(self::SECRET, $page->getContent());

        $this->actingAs($admin, 'admin')->post('/admin/payment-gateway', [
            'manual_enabled' => '0', 'base_url' => self::BASE, 'origin' => 'https://lak44.test', 'api_key' => '',
            'currency' => 'BDT', 'expiry_minutes' => 15, 'deposit_min' => 100, 'deposit_max' => 50000,
        ])->assertSessionHas('success');

        $this->assertTrue(MhPayConfig::automaticActive());
        $this->assertSame(self::KEY, MhPayConfig::apiKey()); // blank field kept the stored key
        $this->assertStringNotContainsString(self::KEY, (string) Setting::where('key', MhPayConfig::KEY_API_KEY)->value('value')); // encrypted at rest
    }

    public function test_admin_test_connection_uses_branch_info_and_reports_domain_errors(): void
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Super Admin', 'email' => 'admin@example.com', 'phone' => '01700000000', 'password' => \Illuminate\Support\Facades\Hash::make('password'), 'role' => 'superadmin', 'status' => 'active', 'is_active' => true]
        );
        Http::fake([
            self::BASE . '/payment/branch-info' => Http::sequence()
                ->push(['success' => true, 'data' => ['name' => 'Main Store', 'allowedDomain' => 'lak44.test', 'isActive' => true]])
                ->push(['success' => false, 'statusCode' => 403, 'errorCode' => 'UNAUTHORIZED_DOMAIN', 'message' => 'Domain not allowed', 'data' => ['requestDomain' => 'lak44.test']], 403),
            self::BASE . '/payment/withdraw/methods' => Http::response(['success' => true, 'data' => ['methods' => [['code' => 'BKASH', 'name' => 'bKash']]]]),
        ]);

        $this->actingAs($admin, 'admin')->post('/admin/payment-gateway/test')->assertSessionHas('success', fn ($m) => str_contains($m, 'Main Store') && str_contains($m, 'BKASH'));
        $this->actingAs($admin, 'admin')->post('/admin/payment-gateway/test')->assertSessionHas('error', fn ($m) => str_contains($m, 'UNAUTHORIZED_DOMAIN'));
    }

    public function test_signing_cannot_be_enabled_without_a_secret(): void
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Super Admin', 'email' => 'admin@example.com', 'phone' => '01700000000', 'password' => \Illuminate\Support\Facades\Hash::make('password'), 'role' => 'superadmin', 'status' => 'active', 'is_active' => true]
        );
        MhPayConfig::storeSecret(MhPayConfig::KEY_WEBHOOK_SECRET, '');

        $this->actingAs($admin, 'admin')->post('/admin/payment-gateway', [
            'manual_enabled' => '1', 'base_url' => self::BASE, 'origin' => 'https://lak44.test',
            'sign_withdraw' => '1', 'expiry_minutes' => 1, 'deposit_min' => 100, 'deposit_max' => 50000,
        ])->assertSessionHas('error');
        $this->assertFalse(MhPayConfig::signWithdrawRequests());
    }

    /* ---------------- Dynamic Gateways, Reopen & Manual Pending ---------------- */

    private function sampleGateways(): array
    {
        return [
            [
                'id' => '2dc0d810-a942-4fe1-826a-0d9b06a78ce3',
                'name' => 'OK Wallet',
                'code' => '01847-348685',
                'category' => 'MFS',
                'type' => 'Personal',
                'icon_url' => 'https://pay.mhpaybd.com/payments/01847-348685.png',
            ],
            [
                'id' => 'e36ed31e-97a1-4312-a1f2-292bf98cc921',
                'name' => 'Rocket',
                'code' => '16216',
                'category' => 'MFS',
                'type' => 'Personal',
                'icon_url' => 'https://pay.mhpaybd.com/payments/16216.png',
            ],
            [
                'id' => 'e36ed31e-97a1-4312-a1f2-292bf98jk921',
                'name' => 'Rocket',
                'code' => '16216',
                'category' => 'MFS',
                'type' => 'Agent',
                'icon_url' => 'https://pay.mhpaybd.com/payments/16216.png',
            ],
        ];
    }

    public function test_deposit_data_loads_dynamic_gateways_and_payment_types(): void
    {
        $this->automatic();
        $p = $this->player();

        Http::fake([
            self::BASE . '/payment/gateways' => Http::response([
                'success' => true,
                'statusCode' => 200,
                'data' => $this->sampleGateways(),
            ]),
        ]);

        $res = $this->actingAs($p, 'player')->getJson('/api/player/deposit-data')->assertOk();

        $this->assertSame(['Personal', 'Agent'], $res->json('auto_deposit.payment_types'));
        $this->assertCount(3, $res->json('auto_deposit.gateways'));
        $this->assertSame('OK Wallet', $res->json('auto_deposit.gateways.0.name'));
        $this->assertSame('01847-348685', $res->json('auto_deposit.gateways.0.code'));
        $this->assertSame('https://pay.mhpaybd.com/payments/01847-348685.png', $res->json('auto_deposit.gateways.0.icon_url'));

        Http::assertSent(fn (HttpRequest $r) => $r->url() === self::BASE . '/payment/gateways'
            && $r->hasHeader('Authorization', 'Bearer ' . self::KEY)
            && $r->hasHeader('X-Domain', 'https://lak44.test'));
    }

    public function test_create_deposit_with_selected_gateway_calls_select_gateway_and_uses_payment_url(): void
    {
        $this->automatic();
        $p = $this->player();
        $uuid = '853e7985-3372-4a41-a2bc-f6e0e193f22d';

        Http::fake([
            self::BASE . '/payment/gateways' => Http::response(['success' => true, 'statusCode' => 200, 'data' => $this->sampleGateways()]),
            self::BASE . '/payment/create' => Http::response(['success' => true, 'statusCode' => 201, 'data' => [
                'trackingUuid' => $uuid,
                'checkoutUrl' => 'https://pay.mhpaybd.com/checkout/' . $uuid,
                'status' => 'PENDING',
                'expiresAt' => now()->addMinutes(15)->toIso8601String(),
            ]], 201),
            'https://pay.mhpaybd.com/api/v1/checkout/session/' . $uuid . '/select-gateway' => Http::response([
                'success' => true,
                'statusCode' => 200,
                'data' => [
                    'paymentUrl' => 'https://pay.mhpaybd.com/checkout/' . $uuid . '/pay',
                ],
            ]),
        ]);

        $res = $this->actingAs($p, 'player')->postJson('/api/player/auto-deposit/create', [
            'amount' => 500,
            'gateway_id' => 'e36ed31e-97a1-4312-a1f2-292bf98jk921',
            'gateway_code' => '16216',
            'payment_type' => 'Agent',
        ])->assertOk();

        $res->assertJson([
            'success' => true,
            'method_name' => 'Rocket',
            'method_code' => '16216',
            'payment_type' => 'Agent',
            'checkout_url' => 'https://pay.mhpaybd.com/checkout/' . $uuid . '/pay',
        ]);

        Http::assertSent(function (HttpRequest $r) use ($uuid) {
            return $r->url() === 'https://pay.mhpaybd.com/api/v1/checkout/session/' . $uuid . '/select-gateway'
                && $r->hasHeader('Origin', 'https://pay.mhpaybd.com')
                && $r->hasHeader('Referer', 'https://pay.mhpaybd.com/checkout/' . $uuid)
                && $r['gatewayCode'] === '16216'
                && $r['channelType'] === 'agent';
        });

        $tx = GatewayTransaction::where('player_id', $p->id)->firstOrFail();
        $this->assertSame('e36ed31e-97a1-4312-a1f2-292bf98jk921', $tx->gateway_id);
        $this->assertSame('16216', $tx->method_code);
        $this->assertSame('Rocket', $tx->method_name);
        $this->assertSame('Agent', $tx->payment_type);
        $this->assertSame('https://pay.mhpaybd.com/checkout/' . $uuid . '/pay', $tx->payment_url);
    }

    public function test_invalid_gateway_selection_is_rejected_on_backend(): void
    {
        $this->automatic();
        $p = $this->player();

        Http::fake([
            self::BASE . '/payment/gateways' => Http::response(['success' => true, 'statusCode' => 200, 'data' => $this->sampleGateways()]),
        ]);

        $this->actingAs($p, 'player')->postJson('/api/player/auto-deposit/create', [
            'amount' => 500,
            'gateway_id' => 'non-existent-id',
            'gateway_code' => 'FAKE',
            'payment_type' => 'Personal',
        ])->assertStatus(422);

        $this->assertDatabaseCount('gateway_transactions', 0);
    }

    public function test_pending_invoice_reuses_same_invoice_and_reopen_verifies_backend_before_redirect(): void
    {
        $this->automatic();
        $p = $this->player();
        $other = $this->player();
        $uuid = '853e7985-3372-4a41-a2bc-reopen00001';

        Http::fake([
            self::BASE . '/payment/gateways' => Http::response(['success' => true, 'statusCode' => 200, 'data' => $this->sampleGateways()]),
            self::BASE . '/payment/create' => Http::response(['success' => true, 'statusCode' => 201, 'data' => [
                'trackingUuid' => $uuid,
                'checkoutUrl' => 'https://pay.mhpaybd.com/checkout/' . $uuid,
                'status' => 'PENDING',
                'expiresAt' => now()->addMinutes(15)->toIso8601String(),
            ]], 201),
            'https://pay.mhpaybd.com/api/v1/checkout/session/' . $uuid . '/select-gateway' => Http::response(['success' => true, 'data' => []]),
            self::BASE . '/payment/verify/' . $uuid => Http::sequence()
                ->push(['success' => true, 'data' => ['trackingUuid' => $uuid, 'status' => 'PENDING', 'amount' => 500, 'currency' => 'BDT']])
                ->push(['success' => true, 'data' => ['trackingUuid' => $uuid, 'status' => 'PENDING', 'amount' => 500, 'currency' => 'BDT']])
                ->push(['success' => true, 'data' => ['trackingUuid' => $uuid, 'status' => 'SUCCESS', 'isCompleted' => true, 'amount' => 500, 'currency' => 'BDT']]),
        ]);

        $first = $this->actingAs($p, 'player')->postJson('/api/player/auto-deposit/create', [
            'amount' => 500,
            'gateway_id' => 'e36ed31e-97a1-4312-a1f2-292bf98cc921',
            'gateway_code' => '16216',
            'payment_type' => 'Personal',
        ])->assertOk();

        // Submitting the same pending payment again does NOT create a new invoice
        $second = $this->actingAs($p, 'player')->postJson('/api/player/auto-deposit/create', [
            'amount' => 500,
            'gateway_id' => 'e36ed31e-97a1-4312-a1f2-292bf98cc921',
            'gateway_code' => '16216',
            'payment_type' => 'Personal',
        ])->assertOk();

        $this->assertSame($first->json('reference'), $second->json('reference'));
        $this->assertDatabaseCount('gateway_transactions', 1);

        // deposit-data exposes can_reopen = true for the pending invoice
        $recent = $this->actingAs($p, 'player')->getJson('/api/player/deposit-data')->assertOk()->json('auto_deposit.recent');
        $this->assertSame($first->json('reference'), $recent[0]['reference']);
        $this->assertSame('pending', $recent[0]['status']);
        $this->assertTrue($recent[0]['can_reopen']);

        // Another player cannot reopen it
        $this->actingAs($other, 'player')->postJson("/api/player/auto-deposit/{$first->json('reference')}/reopen")->assertStatus(404);

        // Reopen succeeds while backend verify reports PENDING
        $reopen = $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$first->json('reference')}/reopen")->assertOk();
        $reopen->assertJson([
            'success' => true,
            'reference' => $first->json('reference'),
            'amount' => 500,
            'method_name' => 'Rocket',
            'payment_type' => 'Personal',
            'redirect_url' => 'https://pay.mhpaybd.com/checkout/' . $uuid,
        ]);

        // Once backend verify reports SUCCESS, reopen is blocked and balance is credited once
        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$first->json('reference')}/reopen")
            ->assertStatus(422)
            ->assertJson(['success' => false, 'status' => 'success']);
        $this->assertEquals(500.00, (float) $p->fresh()->balance);
    }

    public function test_manual_pending_webhook_status_0_and_pending_then_approve_credits_once(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 750);

        // Status 0 -> Manual Pending (no balance credit). Since the 2026-12-12 audit the state is taken from the
        // verify API only (a webhook body never changes it by itself), so the gateway reports status 0 here.
        $mpPhase = true; // this stub answers only during the manual-pending phase, then falls through to later fakes
        Http::fake([self::BASE . '/payment/verify/*' => function () use (&$mpPhase, $tx) { return $mpPhase ? Http::response(array_replace_recursive($this->verifyBody($tx, 'PENDING', 750), ['data' => ['status' => 0]])) : null; }]);
        $body0 = json_encode([
            'id' => 'd-mp-1',
            'event' => 'payment.pending',
            'data' => ['trackingUuid' => $tx->tracking_uuid, 'externalOrderId' => $tx->reference, 'status' => 0],
        ]);
        $this->postWebhook($body0, $this->v2Headers($body0, 'd-mp-1', 'payment.pending'))->assertOk();

        $tx->refresh();
        $this->assertSame('manual_pending', $tx->status);
        $this->assertSame('0', $tx->gateway_status);
        $this->assertNotNull($tx->manual_pending_at);
        $this->assertSame(1, $tx->webhook_events_count);
        $this->assertEquals(0, (float) $p->fresh()->balance);

        // Duplicate Status "Pending" webhook keeps Manual Pending and records event count
        $bodyPending = json_encode([
            'id' => 'd-mp-2',
            'event' => 'payment.pending',
            'data' => ['trackingUuid' => $tx->tracking_uuid, 'externalOrderId' => $tx->reference, 'status' => 'Pending'],
        ]);
        $this->postWebhook($bodyPending, $this->v2Headers($bodyPending, 'd-mp-2', 'payment.pending'))->assertOk();
        $this->assertSame('manual_pending', $tx->fresh()->status);
        $this->assertSame(2, $tx->fresh()->webhook_events_count);
        $this->assertEquals(0, (float) $p->fresh()->balance);

        // deposit-data exposes manual_pending with can_reopen = false
        $recent = $this->actingAs($p, 'player')->getJson('/api/player/deposit-data')->assertOk()->json('auto_deposit.recent');
        $this->assertSame('manual_pending', $recent[0]['status']);
        $this->assertFalse($recent[0]['can_reopen']);

        $mpPhase = false;
        // Reconcile while gateway still reports PENDING keeps manual_pending intact
        Http::fake([
            self::BASE . '/payment/verify/*' => Http::sequence()
                ->push($this->verifyBody($tx, 'PENDING', 750))
                ->push($this->verifyBody($tx, 'SUCCESS', 750)),
        ]);
        Artisan::call('mhpay:reconcile');
        $this->assertSame('manual_pending', $tx->fresh()->status);

        // Approve webhook -> Success (credits once)
        $bodyApprove = json_encode([
            'id' => 'd-ap-1',
            'event' => 'payment.approved',
            'data' => ['trackingUuid' => $tx->tracking_uuid, 'externalOrderId' => $tx->reference, 'status' => 'Approve'],
        ]);
        $this->postWebhook($bodyApprove, $this->v2Headers($bodyApprove, 'd-ap-1', 'payment.approved'))->assertOk();
        // Duplicate Approve webhooks (both same and new delivery ID) must never double-credit
        $this->postWebhook($bodyApprove, $this->v2Headers($bodyApprove, 'd-ap-1', 'payment.approved'))->assertOk();
        $bodyApprove2 = json_encode([
            'id' => 'd-ap-2',
            'event' => 'payment.success',
            'data' => ['trackingUuid' => $tx->tracking_uuid, 'externalOrderId' => $tx->reference, 'status' => 'SUCCESS'],
        ]);
        $this->postWebhook($bodyApprove2, $this->v2Headers($bodyApprove2, 'd-ap-2', 'payment.success'))->assertOk();

        $tx->refresh();
        $this->assertSame('success', $tx->status);
        $this->assertSame(5, $tx->webhook_events_count);
        $this->assertEquals(750.00, (float) $p->fresh()->balance);
        $this->assertSame(1, DepositRequest::where('transaction_id', 'MHPAY-' . $tx->tracking_uuid)->count());
        $this->assertSame(2, $tx->webhookEvents()->where('is_duplicate', true)->where('resulting_status', 'success')->count());
    }

    public function test_manual_pending_to_cancel_never_credits_even_on_later_approve_webhook(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 600);

        // Status "Pending" -> Manual Pending (state taken from the verify API, see audit 2026-12-12)
        $mpPhase = true; // this stub answers only during the manual-pending phase, then falls through to later fakes
        Http::fake([self::BASE . '/payment/verify/*' => function () use (&$mpPhase, $tx) { return $mpPhase ? Http::response(array_replace_recursive($this->verifyBody($tx, 'PENDING', 600), ['data' => ['status' => 'MANUAL_PENDING']])) : null; }]);
        $bodyPending = json_encode([
            'id' => 'd-c-1',
            'event' => 'payment.pending',
            'data' => ['trackingUuid' => $tx->tracking_uuid, 'externalOrderId' => $tx->reference, 'status' => 'Pending'],
        ]);
        $this->postWebhook($bodyPending, $this->v2Headers($bodyPending, 'd-c-1', 'payment.pending'))->assertOk();
        $this->assertSame('manual_pending', $tx->fresh()->status);

        $mpPhase = false;
        // Cancel webhook -> Cancelled (no balance added)
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'CANCEL', 600))]);
        $bodyCancel = json_encode([
            'id' => 'd-c-2',
            'event' => 'payment.cancel',
            'data' => ['trackingUuid' => $tx->tracking_uuid, 'externalOrderId' => $tx->reference, 'status' => 'Cancel'],
        ]);
        $this->postWebhook($bodyCancel, $this->v2Headers($bodyCancel, 'd-c-2', 'payment.cancel'))->assertOk();

        $this->assertSame('cancelled', $tx->fresh()->status);
        $this->assertEquals(0, (float) $p->fresh()->balance);

        // Even if an Approve webhook arrives afterward for a cancelled invoice, it is ignored and never credited
        $bodyLateApprove = json_encode([
            'id' => 'd-c-3',
            'event' => 'payment.approved',
            'data' => ['trackingUuid' => $tx->tracking_uuid, 'externalOrderId' => $tx->reference, 'status' => 'Approve'],
        ]);
        $this->postWebhook($bodyLateApprove, $this->v2Headers($bodyLateApprove, 'd-c-3', 'payment.approved'))->assertOk();

        $this->assertSame('cancelled', $tx->fresh()->status);
        $this->assertEquals(0, (float) $p->fresh()->balance);
        $this->assertSame(3, $tx->fresh()->webhook_events_count);
        $this->assertDatabaseCount('deposit_requests', 0);
    }

    public function test_automatic_deposit_exposes_and_credits_deposit_bonus_like_manual(): void
    {
        $this->automatic();
        Setting::set('deposit_bonus_percentage', '3');
        $p = $this->player();

        Http::fake([
            self::BASE . '/payment/gateways' => Http::response(['success' => true, 'statusCode' => 200, 'data' => $this->sampleGateways()]),
        ]);

        $depData = $this->actingAs($p, 'player')->getJson('/api/player/deposit-data')->assertOk();
        $this->assertEquals(3.0, (float) $depData->json('auto_deposit.bonus_percentage'));

        $tx = $this->createSession($p, 1000);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'SUCCESS', 1000))]);

        $this->actingAs($p, 'player')->postJson("/api/player/auto-deposit/{$tx->reference}/verify")
            ->assertOk()
            ->assertJson(['status' => 'success']);

        // 1000 + 3% bonus = 1030.00 credited once
        $this->assertEquals(1030.00, (float) $p->fresh()->balance);
        $deposit = DepositRequest::where('transaction_id', 'MHPAY-' . $tx->tracking_uuid)->firstOrFail();
        $this->assertEquals(3.0, (float) $deposit->bonus_percentage);
        $this->assertEquals(30.0, (float) $deposit->bonus_amount);
    }

    /* ---------------- Audit 2026-12-12 regressions ---------------- */

    public function test_v1_only_signature_is_rejected_for_real_payment_events(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'SUCCESS', 500))]);
        $body = json_encode(['id' => 'd-v1', 'event' => 'payment.success', 'data' => ['trackingUuid' => $tx->tracking_uuid]]);

        // Untimestamped V1 (replayable) is accepted for test pings only
        $this->postWebhook($body, ['X-MHPAY-Signature' => 'sha256=' . hash_hmac('sha256', $body, self::SECRET)])->assertStatus(401);
        $this->assertEquals(0, (float) $p->fresh()->balance);

        $ping = json_encode(['id' => 'd-ping', 'event' => 'payment.test_ping']);
        $this->postWebhook($ping, ['X-MHPAY-Signature' => 'sha256=' . hash_hmac('sha256', $ping, self::SECRET)])->assertOk();
    }

    public function test_v2_signature_without_delivery_id_in_signed_string_is_accepted(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 500);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'SUCCESS', 500))]);
        $body = json_encode(['id' => 'd-tb', 'event' => 'payment.success', 'data' => ['trackingUuid' => $tx->tracking_uuid]]);
        $t = time();
        $this->postWebhook($body, [
            'X-MHPAY-Delivery' => 'd-tb',
            'X-MHPAY-Signature-V2' => "t={$t},v1=" . hash_hmac('sha256', "{$t}.{$body}", self::SECRET),
        ])->assertOk();
        $this->assertSame('success', $tx->fresh()->status);
        $this->assertEquals(500.0, (float) $p->fresh()->balance);
    }

    public function test_cancel_webhook_does_not_close_manual_pending_when_gateway_still_pending(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 400);
        $tx->update(['status' => 'manual_pending']);
        Http::fake([self::BASE . '/payment/verify/*' => Http::response(array_replace_recursive($this->verifyBody($tx, 'PENDING', 400), ['data' => ['status' => 'MANUAL_PENDING']]))]);
        $body = json_encode(['id' => 'd-cx', 'event' => 'payment.cancel', 'data' => ['trackingUuid' => $tx->tracking_uuid, 'status' => 'Cancel']]);
        $this->postWebhook($body, $this->v2Headers($body, 'd-cx', 'payment.cancel'))->assertOk();
        $this->assertSame('manual_pending', $tx->fresh()->status);
    }

    public function test_reconcile_still_checks_deposits_older_than_three_days(): void
    {
        $this->automatic();
        $p = $this->player();
        $tx = $this->createSession($p, 300);
        $tx->forceFill(['status' => 'manual_pending', 'created_at' => now()->subDays(10), 'last_checked_at' => now()->subHours(2)])->save();
        Http::fake([self::BASE . '/payment/verify/*' => Http::response($this->verifyBody($tx, 'SUCCESS', 300))]);
        Artisan::call('mhpay:reconcile');
        $this->assertSame('success', $tx->fresh()->status);
        $this->assertEquals(300.0, (float) $p->fresh()->balance);
    }
}
