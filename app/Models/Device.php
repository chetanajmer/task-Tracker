<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    protected $guarded = [];

    /** Browsers only ever hand out addresses at these push services; anything else is refused. */
    public static function allowed(string $endpoint): bool
    {
        $u = parse_url($endpoint);

        return ($u['scheme'] ?? '') === 'https' && ! isset($u['port']) && ! isset($u['user'])
            && preg_match('/^(fcm\.googleapis\.com|([a-z0-9-]+\.)*push\.services\.mozilla\.com|([a-z0-9-]+\.)*notify\.windows\.com|([a-z0-9-]+\.)*push\.apple\.com)$/i', $u['host'] ?? '') === 1;
    }
}
