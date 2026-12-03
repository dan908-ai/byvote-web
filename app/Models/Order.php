<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const PAYMENT_METHODS = [
        'ewallet' => 'E-wallet (GoPay, OVO, DANA)',
        'va' => 'Virtual Account bank',
        'pulsa' => 'Potong pulsa by.U',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function credit(): HasOne
    {
        return $this->hasOne(VoteCredit::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
