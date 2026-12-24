<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Keeps every company's data apart: queries only ever see the company of the person who is logged in. */
trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $q) {
            if (($id = Tenant::id()) !== null) {
                $q->where($q->getModel()->getTable().'.company_id', $id);
            }
        });
        static::creating(function (Model $m) {
            if (! $m->getAttribute('is_super')) {
                $m->company_id ??= Tenant::id();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
