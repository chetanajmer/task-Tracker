<?php

namespace App\Support;

use App\Models\Alert;
use App\Models\Device;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;
use Throwable;

/** Saves a notification for each person and rings the devices that allowed it. */
class Notify
{
    /** @param Collection<int, User> $users */
    public static function send(Collection $users, string $title, string $body, string $url): void
    {
        $body = Str::limit(trim(preg_replace('/\s+/', ' ', $body)), 280);
        $title = Str::limit($title, 90);
        $sent = [];
        foreach ($users->where('active', true)->unique('id') as $user) {
            $alert = Alert::create(['company_id' => $user->company_id, 'user_id' => $user->id, 'title' => $title, 'body' => $body, 'url' => $url]);
            $sent[$user->id] = ['id' => $alert->id, 'title' => $title, 'body' => $body, 'url' => $url];
        }
        if ($sent && self::publicKey()) {
            defer(fn () => self::push($sent)); // after the page has been answered, so nobody waits
        }
    }

    public static function publicKey(): string
    {
        return Platform::get('push_public');
    }

    /** Made once per installation. New keys would silence every device that already said yes. */
    public static function makeKeys(): bool
    {
        if (self::publicKey()) {
            return false;
        }
        $k = VAPID::createVapidKeys();
        Platform::put('push_private', Crypt::encryptString($k['privateKey']));
        Platform::put('push_public', $k['publicKey']);

        return true;
    }

    /** @param array<int, array> $sent message per user id */
    private static function push(array $sent): void
    {
        try {
            $web = new WebPush(
                ['VAPID' => ['subject' => config('app.url'), 'publicKey' => self::publicKey(), 'privateKey' => Crypt::decryptString(Platform::get('push_private'))]],
                ['TTL' => 43200, 'urgency' => 'high'],
                new Client(['timeout' => 8, 'connect_timeout' => 4, 'allow_redirects' => false, 'http_errors' => false]),
            );
            $web->setReuseVAPIDHeaders(true);
            foreach (Device::whereIn('user_id', array_keys($sent))->get() as $d) {
                $web->queueNotification(new Subscription($d->endpoint, $d->p256dh, $d->auth, 'aes128gcm'), json_encode($sent[$d->user_id], JSON_UNESCAPED_UNICODE));
            }
            foreach ($web->flush() as $r) {
                if ($r->isSubscriptionExpired()) {
                    Device::where('hash', hash('sha256', $r->getEndpoint()))->delete();
                } elseif (! $r->isSuccess()) {
                    Log::warning('Push failed', ['host' => parse_url($r->getEndpoint(), PHP_URL_HOST), 'reason' => Str::limit($r->getReason(), 200)]);
                }
            }
        } catch (Throwable $e) {
            Log::error('Push could not be sent', ['error' => $e->getMessage()]);
        }
    }
}
