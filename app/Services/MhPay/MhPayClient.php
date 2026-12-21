<?php

namespace App\Services\MhPay;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin HTTP client for the documented MHPay endpoints:
 *   GET  /payment/branch-info
 *   GET  /payment/gateways
 *   POST /payment/create
 *   POST {checkoutOrigin}/api/v1/checkout/session/{trackingUuid}/select-gateway
 *   GET  /payment/verify/{trackingUuid}
 *   GET  /payment/withdraw/methods
 *   POST /payment/withdraw/create            (optionally HMAC-signed, see signWithdraw)
 *   GET  /payment/withdraw/status/{requestRef}
 * Every API-key call sends `Authorization: Bearer <key>` and the registered Branch domain as `X-Domain`
 * (server-to-server calls have no browser Origin/Referer).
 *
 * Returns a normalized array:
 *   ok (bool), http (int|null), body (array), data (array), error_code (?string), message (?string),
 *   network_error (bool: request may or may not have reached the gateway), not_sent (bool)
 */
class MhPayClient
{
    private const CONNECT_TIMEOUT = 5;
    private const TIMEOUT = 20;

    public function branchInfo(): array
    {
        return $this->send('GET', '/payment/branch-info', [], true);
    }

    public function paymentGateways(): array
    {
        return $this->send('GET', '/payment/gateways', [], true);
    }

    public function createPayment(array $payload): array
    {
        return $this->send('POST', '/payment/create', $payload, false);
    }

    /**
     * Select a specific gateway & channel type for an existing checkout session.
     */
    public function selectGateway(string $checkoutUrl, string $trackingUuid, string $gatewayCode, string $channelType): array
    {
        $parts = parse_url($checkoutUrl);
        $fallbackOrigin = rtrim((string) config('services.mhpay.checkout_origin', ''), '/');
        $origin = (!empty($parts['scheme']) && !empty($parts['host']))
            ? $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '')
            : $fallbackOrigin;

        if ($origin === '') {
            return [
                'ok' => false,
                'http' => null,
                'body' => [],
                'data' => [],
                'error_code' => 'CHECKOUT_ORIGIN_MISSING',
                'message' => 'Payment checkout origin is not configured.',
                'network_error' => false,
                'not_sent' => true,
            ];
        }

        $url = $origin . '/api/v1/checkout/session/' . rawurlencode($trackingUuid) . '/select-gateway';
        $payload = [
            'gatewayCode' => $gatewayCode,
            'channelType' => strtolower(trim($channelType)),
        ];

        try {
            $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $response = Http::withHeaders([
                    'Accept' => 'application/json',
                    'Origin' => $origin,
                    'Referer' => $checkoutUrl,
                ])
                ->acceptJson()
                ->connectTimeout(self::CONNECT_TIMEOUT)
                ->timeout(self::TIMEOUT)
                ->withBody($rawBody, 'application/json')
                ->post($url);

            $body = $response->json();
            $body = is_array($body) ? $body : [];
            $http = $response->status();

            if ($response->successful() && ($body['success'] ?? true) !== false) {
                return $this->result(true, $http, $body, null, $body['message'] ?? null, false);
            }

            $errorCode = $body['errorCode'] ?? $body['error_code'] ?? $body['code'] ?? ($body['error']['code'] ?? null);
            $message = $body['message'] ?? ($body['error']['message'] ?? null) ?? ('HTTP ' . $http);

            return $this->result(false, $http, $body, is_string($errorCode) ? $errorCode : null, is_string($message) ? $message : 'HTTP ' . $http, false);
        } catch (ConnectionException $e) {
            return $this->result(false, null, [], 'NETWORK_ERROR', 'Could not reach the checkout gateway.', true);
        } catch (\Throwable $e) {
            Log::error('MHPay selectGateway error: ' . get_class($e));
            return $this->result(false, null, [], 'CLIENT_ERROR', 'Checkout gateway selection failed.', true);
        }
    }

    public function verifyPayment(string $trackingUuid): array
    {
        return $this->send('GET', '/payment/verify/' . rawurlencode($trackingUuid), [], true);
    }

    public function withdrawMethods(): array
    {
        return $this->send('GET', '/payment/withdraw/methods', [], true);
    }

    /** Safe to re-send later: the gateway de-duplicates on idempotencyKey (a replay returns the original request). */
    public function createWithdraw(array $payload): array
    {
        return $this->send('POST', '/payment/withdraw/create', $payload, false, MhPayConfig::signWithdrawRequests());
    }

    public function withdrawStatus(string $requestRef): array
    {
        return $this->send('GET', '/payment/withdraw/status/' . rawurlencode($requestRef), [], true);
    }

    private function request(): PendingRequest
    {
        return Http::withHeaders([
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . MhPayConfig::apiKey(),
                'X-Domain' => MhPayConfig::origin(),
            ])
            ->acceptJson()
            ->connectTimeout(self::CONNECT_TIMEOUT)
            ->timeout(self::TIMEOUT);
    }

    /**
     * Request-signing headers for POST /payment/withdraw/create:
     * X-MHPAY-Signature = "sha256=" + HMAC-SHA256(secret, timestamp . "." . requestId . "." . rawBody).
     * A new request id is generated for every send, including retries (a reused id is rejected as a replay).
     */
    public static function signWithdraw(string $rawBody, string $secret, ?int $timestamp = null, ?string $requestId = null): array
    {
        $timestamp = (string) ($timestamp ?? time());
        $requestId = $requestId ?? (string) \Illuminate\Support\Str::uuid();

        return [
            'X-MHPAY-Timestamp' => $timestamp,
            'X-MHPAY-Request-Id' => $requestId,
            'X-MHPAY-Signature' => 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $requestId . '.' . $rawBody, $secret),
        ];
    }

    private function send(string $method, string $path, array $payload, bool $retryable, bool $sign = false): array
    {
        if (!MhPayConfig::isConfigured()) {
            return $this->result(false, null, [], 'NOT_CONFIGURED', 'Payment gateway is not configured.', false, true);
        }

        $url = MhPayConfig::baseUrl() . $path;
        $attempts = $retryable ? 3 : 1;
        $last = null;

        for ($i = 1; $i <= $attempts; $i++) {
            try {
                if ($method === 'GET') {
                    $response = $this->request()->get($url);
                } else {
                    // Serialize once; when signing, the exact signed string is the body that is sent.
                    $rawBody = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    $pending = $this->request();
                    if ($sign) {
                        $secret = MhPayConfig::withdrawSigningSecret();
                        if ($secret === '') {
                            return $this->result(false, null, [], 'SIGNING_SECRET_NOT_CONFIGURED', 'Withdrawal request signing is enabled but no signing secret is saved.', false, true);
                        }
                        $pending = $pending->withHeaders(self::signWithdraw($rawBody, $secret));
                    }
                    $response = $pending->withBody($rawBody, 'application/json')->post($url);
                }

                $body = $response->json();
                $body = is_array($body) ? $body : [];
                $http = $response->status();

                if ($response->successful() && ($body['success'] ?? true) !== false) {
                    return $this->result(true, $http, $body, null, $body['message'] ?? null, false);
                }

                $errorCode = $body['errorCode'] ?? $body['error_code'] ?? $body['code'] ?? ($body['error']['code'] ?? null);
                $message = $body['message'] ?? ($body['error']['message'] ?? null) ?? ('HTTP ' . $http);
                $last = $this->result(false, $http, $body, is_string($errorCode) ? $errorCode : null, is_string($message) ? $message : 'HTTP ' . $http, false);

                // Retry only idempotent reads on server errors
                if (!$retryable || $http < 500) {
                    break;
                }
            } catch (ConnectionException $e) {
                $last = $this->result(false, null, [], 'NETWORK_ERROR', 'Could not reach the payment gateway.', true);
            } catch (\Throwable $e) {
                Log::error('MHPay client error: ' . get_class($e));
                $last = $this->result(false, null, [], 'CLIENT_ERROR', 'Payment gateway request failed.', true);
            }

            if ($i < $attempts) {
                usleep(300000 * $i);
            }
        }

        Log::warning('MHPay API call failed', [
            'endpoint' => $method . ' ' . $path,
            'http' => $last['http'],
            'error_code' => $last['error_code'],
            'message' => $last['message'],
        ]);

        return $last;
    }

    private function result(bool $ok, ?int $http, array $body, ?string $errorCode, ?string $message, bool $networkError, bool $notSent = false): array
    {
        return [
            'ok' => $ok,
            'http' => $http,
            'body' => $body,
            'data' => is_array($body['data'] ?? null) ? $body['data'] : [],
            'error_code' => $errorCode,
            'message' => $message,
            'network_error' => $networkError,
            'not_sent' => $notSent, // request was never sent (local config problem)
        ];
    }

    /**
     * Verify a webhook against one secret (constant-time).
     *  V2 (preferred): X-MHPAY-Signature-V2 "t=<unix>,v1=<hex>" = HMAC(secret, t . "." . deliveryId . "." . rawBody),
     *                  rejected when t is more than $tolerance seconds from our clock.
     *  V1 (test pings): X-MHPAY-Signature "sha256=<hex>" = HMAC(secret, rawBody).
     * When a V2 header and delivery id are present, only V2 is accepted.
     */
    public static function verifyWebhookSignature(string $rawBody, ?string $sigV1, ?string $sigV2, ?string $deliveryId, string $secret, int $tolerance = 300, ?int $now = null, bool $allowV1 = true): bool
    {
        return self::matchWebhookSignature($rawBody, $sigV1, $sigV2, $deliveryId, $secret, $tolerance, $now, $allowV1) !== null;
    }

    /**
     * Same check as verifyWebhookSignature(), returning which variant matched (for diagnostics) or null.
     * V2 accepts the documented canonical string t.deliveryId.body, plus t.body (some gateway builds sign
     * without the delivery id). Both are HMAC'ed with the secret and bound to the timestamp tolerance,
     * so neither weakens authenticity or replay protection. V1 (untimestamped, replayable) is only accepted
     * when $allowV1 is true, i.e. for test pings.
     */
    public static function matchWebhookSignature(string $rawBody, ?string $sigV1, ?string $sigV2, ?string $deliveryId, string $secret, int $tolerance = 300, ?int $now = null, bool $allowV1 = true): ?string
    {
        if ($secret === '') {
            return null;
        }

        $sigV2 = trim((string) $sigV2);
        $deliveryId = trim((string) $deliveryId);
        if ($sigV2 !== '') {
            $parts = self::parseV2Header($sigV2);
            $t = $parts['t'] ?? '';
            $given = strtolower((string) ($parts['v1'] ?? ''));
            if ($given === '' || !ctype_digit($t) || abs(($now ?? time()) - (int) $t) > $tolerance) {
                return null;
            }
            $candidates = [];
            if ($deliveryId !== '') {
                $candidates['v2:t.delivery.body'] = $t . '.' . $deliveryId . '.' . $rawBody;
            }
            $candidates['v2:t.body'] = $t . '.' . $rawBody;
            foreach ($candidates as $variant => $signed) {
                if (hash_equals(hash_hmac('sha256', $signed, $secret), $given)) {
                    return $variant;
                }
            }
            return null;
        }

        if (!$allowV1) {
            return null;
        }
        $sigV1 = trim((string) $sigV1);
        if (!str_starts_with(strtolower($sigV1), 'sha256=')) {
            return null;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), strtolower(substr($sigV1, 7))) ? 'v1' : null;
    }

    /** @return array<string, string> */
    public static function parseV2Header(string $sigV2): array
    {
        $parts = [];
        foreach (explode(',', $sigV2) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) === 2) {
                $parts[trim($kv[0])] = trim($kv[1]);
            }
        }
        return $parts;
    }
}
