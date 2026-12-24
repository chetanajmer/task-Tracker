<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Cashfree orders API and webhook check (https://docs.cashfree.com). Same flow as LeadDesk. */
class Cashfree
{
    public function ready(): bool
    {
        $k = Platform::cashfree();

        return $k['app_id'] !== '' && $k['secret'] !== '';
    }

    public function mode(): string
    {
        return Platform::cashfree()['env'];
    }

    private function client(?array $keys = null): PendingRequest
    {
        $k = $keys ?? Platform::cashfree();

        return Http::baseUrl($k['env'] === 'production' ? 'https://api.cashfree.com/pg' : 'https://sandbox.cashfree.com/pg')
            ->withHeaders(['x-client-id' => $k['app_id'], 'x-client-secret' => $k['secret'], 'x-api-version' => config('services.cashfree.api_version')])
            ->acceptJson()->asJson()->timeout(20);
    }

    private function read(Response $res): array
    {
        if ($res->failed()) {
            throw new RuntimeException('Cashfree: '.($res->json('message') ?? $res->status()));
        }

        return (array) $res->json();
    }

    public function createOrder(array $payload): array
    {
        return $this->read($this->client()->post('/orders', $payload));
    }

    public function getOrder(string $id): array
    {
        return $this->read($this->client()->get('/orders/'.rawurlencode($id)));
    }

    public function successfulPayment(string $id): ?array
    {
        $res = $this->client()->get('/orders/'.rawurlencode($id).'/payments');

        return $res->successful() ? collect($res->json())->firstWhere('payment_status', 'SUCCESS') : null;
    }

    /** Asks for an order that can't exist: 404 means the keys work, 401 means they don't. Returns the problem, if any. */
    public function checkKeys(string $appId, string $secret, string $env): ?string
    {
        try {
            $res = $this->client(['app_id' => $appId, 'secret' => $secret, 'env' => $env])->get('/orders/TTKEYCHECK'.now()->format('ymdHis'));
        } catch (\Throwable) {
            return 'Could not reach Cashfree. Try again in a minute.';
        }

        return match (true) {
            $res->status() === 404 || $res->successful() => null,
            $res->status() === 401 => 'Cashfree did not accept these keys. Check that both are from the '.($env === 'production' ? 'live' : 'test').' section.',
            default => 'Cashfree said: '.($res->json('message') ?: $res->status()),
        };
    }

    /** Signature = base64(HMAC-SHA256(timestamp + raw body, secret key)). */
    public function signed(string $body, ?string $time, ?string $signature): bool
    {
        return $time && $signature && $this->ready()
            && hash_equals(base64_encode(hash_hmac('sha256', $time.$body, Platform::cashfree()['secret'], true)), $signature);
    }
}
