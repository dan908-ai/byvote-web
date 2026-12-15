<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoteCredit extends Model
{
    /** Masa berlaku suara sejak didapat (hari). */
    public const VALID_DAYS = 90;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeUsable(Builder $q): Builder
    {
        return $q->where('remaining', '>', 0)->where('expires_at', '>', now());
    }
}
