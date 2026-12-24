<?php

namespace App\Models;

use App\Support\Platform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $guarded = [];

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'price' => 'integer', 'ends_at' => 'datetime'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Rupees a month: this company's own price, or the normal one. */
    public function monthly(): int
    {
        return $this->price ?? Platform::price();
    }

    public function isFree(): bool
    {
        return $this->monthly() === 0;
    }

    /** May the team use the app today? */
    public function isOpen(): bool
    {
        return $this->active && ($this->isFree() || (bool) $this->ends_at?->isFuture());
    }

    public function status(): string
    {
        return match (true) {
            ! $this->active => 'Switched off',
            $this->isFree() => 'Free',
            ! $this->isOpen() => 'Ended',
            $this->payments()->where('status', 'paid')->exists() => 'Paid',
            default => 'Trial',
        };
    }

    /** "today", "tomorrow" or "on 3 Jan" when the plan is about to end. */
    public function endsSoon(): ?string
    {
        if ($this->isFree() || ! $this->ends_at || $this->ends_at->isPast() || $this->ends_at->gt(now()->addDays(4)->endOfDay())) {
            return null;
        }

        return $this->ends_at->isToday() ? 'today' : ($this->ends_at->isTomorrow() ? 'tomorrow' : 'on '.$this->ends_at->format('j M'));
    }
}
