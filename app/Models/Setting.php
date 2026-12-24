<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const DEFAULTS = [
        'report_by' => '19:00',
        'off_days' => '0', // 0 = Sunday
        'quick_tasks' => "Site visit\nMeasurements\n2D layout\n3D design\nClient meeting\nMaterial selection\nQuotation\nVendor follow-up",
    ];

    public $timestamps = false;

    protected $guarded = [];

    /** Every company has its own settings. Company 0 holds the seller's (see Platform). */
    public static function read(string $key, ?int $company = null): string
    {
        $company ??= Tenant::id() ?? 0;
        $name = "tracker.settings.$company";
        $all = app()->bound($name) ? app($name) : tap(static::where('company_id', $company)->pluck('value', 'key')->all(), fn ($v) => app()->instance($name, $v));

        return (string) ($all[$key] ?? self::DEFAULTS[$key] ?? '');
    }

    public static function write(string $key, ?string $value, ?int $company = null): void
    {
        $company ??= Tenant::id() ?? 0;
        static::upsert([['company_id' => $company, 'key' => $key, 'value' => $value]], ['company_id', 'key'], ['value']);
        app()->forgetInstance("tracker.settings.$company");
    }

    /** @return list<string> */
    public static function lines(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', static::read($key)))));
    }
}
