<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $attributes = ['on_leave' => false];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'sent_at' => 'datetime', 'seen_at' => 'datetime', 'on_leave' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->oldest('id');
    }

    /** Sent only after the day was over. */
    public function isLate(): bool
    {
        return $this->sent_at && $this->sent_at->toDateString() > $this->day;
    }
}
