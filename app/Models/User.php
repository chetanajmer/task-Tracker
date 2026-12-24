<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['is_admin' => false, 'is_super' => false, 'reports' => true, 'active' => true];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_admin' => 'boolean', 'is_super' => 'boolean', 'reports' => 'boolean', 'active' => 'boolean', 'last_seen_at' => 'datetime'];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function dayReports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /** People who are expected to send a daily report. */
    public function scopeReporting(Builder $q): void
    {
        $q->where('active', true)->where('reports', true)->orderBy('name');
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }

    public function initials(): string
    {
        $w = preg_split('/\s+/', trim($this->name));

        return mb_strtoupper(mb_substr($w[0], 0, 1).(count($w) > 1 ? mb_substr(end($w), 0, 1) : ''));
    }

    public function whatsapp(string $text): string
    {
        return "https://wa.me/91{$this->phone}?text=".rawurlencode($text);
    }

    /** Keep only the ten digits of an Indian mobile number. */
    public static function cleanPhone(?string $phone): string
    {
        return substr(preg_replace('/\D/', '', (string) $phone), -10);
    }
}
