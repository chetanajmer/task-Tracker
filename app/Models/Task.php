<?php

namespace App\Models;

use App\Support\Days;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use BelongsToCompany;

    public const STATUSES = ['todo' => 'To do', 'doing' => 'Working', 'done' => 'Done', 'stuck' => 'Stuck'];

    protected $guarded = [];

    protected $attributes = ['status' => 'todo', 'moved' => false];

    protected function casts(): array
    {
        return ['done_at' => 'datetime', 'moved' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (Task $t) => $t->photos->each->delete());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function label(): string
    {
        return self::STATUSES[$this->status];
    }

    /** Days this work has been pending, counting from the day it was first planned. */
    public function age(): int
    {
        return $this->since ? Days::between($this->since, $this->day) : 0;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->done_at = $status === 'done' ? ($this->done_at ?? now()) : null;
    }
}
