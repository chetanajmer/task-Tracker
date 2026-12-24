<?php

namespace App\Support;

/** The company whose data this request may touch. Set as soon as somebody is recognised (see AppServiceProvider). */
class Tenant
{
    public static function set(?int $id): void
    {
        app()->instance('tenant', $id);
    }

    public static function id(): ?int
    {
        return app()->bound('tenant') ? app('tenant') : null;
    }
}
