<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

/** Settings that belong to the seller: price, trial, business details and the payment keys. */
class Platform
{
    public const DEFAULTS = ['price' => '499', 'trial_days' => '7', 'legal_name' => 'Task Tracker', 'email' => '', 'address' => '', 'gstin' => ''];

    public static function get(string $key): string
    {
        $value = Setting::read("seller.$key", 0);

        return $value !== '' ? $value : (self::DEFAULTS[$key] ?? '');
    }

    public static function put(string $key, ?string $value): void
    {
        Setting::write("seller.$key", $value, 0);
    }

    public static function price(): int
    {
        return (int) self::get('price');
    }

    public static function trialDays(): int
    {
        return (int) self::get('trial_days');
    }

    public static function rupees(int $amount): string
    {
        // Indian grouping: 1,00,000
        return '₹'.preg_replace('/(\d+?)(?=(\d\d)+(\d)(?!\d))/', '$1,', (string) $amount);
    }

    /** @return array{app_id: string, secret: string, env: string} */
    public static function cashfree(): array
    {
        if (self::get('cashfree_app_id') && self::get('cashfree_secret')) {
            try {
                return ['app_id' => self::get('cashfree_app_id'), 'secret' => Crypt::decryptString(self::get('cashfree_secret')), 'env' => self::get('cashfree_env') === 'sandbox' ? 'sandbox' : 'production'];
            } catch (\Throwable) {
                // APP_KEY was changed, so the saved secret can't be read any more
            }
        }

        return ['app_id' => (string) config('services.cashfree.app_id'), 'secret' => (string) config('services.cashfree.secret'), 'env' => config('services.cashfree.env') === 'production' ? 'production' : 'sandbox'];
    }

    public static function putCashfree(string $appId, string $secret, string $env): void
    {
        self::put('cashfree_app_id', $appId);
        self::put('cashfree_secret', Crypt::encryptString($secret));
        self::put('cashfree_env', $env);
    }
}
