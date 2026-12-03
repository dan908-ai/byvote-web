<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Event extends Model
{
    public const STATUS_LABELS = [
        'buka' => 'Buka',
        'segera' => 'Segera',
        'selesai' => 'Selesai',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'announced_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('sort');
    }

    public function candidates(): HasManyThrough
    {
        return $this->hasManyThrough(Candidate::class, Category::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    public function scopeStatus(Builder $q, string $status): Builder
    {
        return match ($status) {
            'buka' => $q->where('start_at', '<=', now())->where('end_at', '>', now()),
            'segera' => $q->where('start_at', '>', now()),
            'selesai' => $q->where('end_at', '<=', now()),
            default => $q,
        };
    }

    public function status(): string
    {
        if ($this->start_at->isFuture()) {
            return 'segera';
        }

        return $this->end_at->isPast() ? 'selesai' : 'buka';
    }

    public function isOpen(): bool
    {
        return $this->status() === 'buka';
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status()];
    }

    public function periodLabel(): string
    {
        $s = $this->start_at->locale('id');
        $e = $this->end_at->locale('id');

        if ($s->isSameMonth($e)) {
            return $s->format('j').'–'.$e->translatedFormat('j M Y');
        }

        return $s->translatedFormat('j M').' – '.$e->translatedFormat('j M Y');
    }
}
