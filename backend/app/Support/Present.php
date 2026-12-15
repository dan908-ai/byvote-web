<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Event;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vote;

/**
 * Bentuk JSON yang dikirim API ke frontend. Satu tempat supaya setiap endpoint
 * memakai nama field yang sama dan data sensitif (nomor HP) tidak bocor.
 */
class Present
{
    public static function time($t): ?string
    {
        return $t?->toIso8601String();
    }

    public static function me(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'role' => $u->role,
            'avatar' => $u->avatar,
            'hide_name' => (bool) $u->hide_name,
            'msisdn_masked' => $u->maskedMsisdn(),
            'balance' => $u->voteBalance(),
        ];
    }

    /** Pengguna yang tampil publik (feed, top pendukung). */
    public static function publicUser(?User $u, bool $anonymous = false): array
    {
        if (! $u || $anonymous || $u->hide_name) {
            return ['name' => 'Pendukung rahasia', 'avatar' => null, 'anonymous' => true];
        }

        return ['name' => $u->name, 'avatar' => $u->avatar, 'anonymous' => false];
    }

    public static function event(Event $e): array
    {
        return [
            'id' => $e->id,
            'slug' => $e->slug,
            'name' => $e->name,
            'organizer' => $e->organizer,
            'location' => $e->location,
            'description' => $e->description,
            'rules' => $e->rules,
            'theme' => $e->theme,
            'status' => $e->status(),
            'is_published' => (bool) $e->is_published,
            'start_at' => self::time($e->start_at),
            'end_at' => self::time($e->end_at),
            'announced_at' => self::time($e->announced_at),
            'categories_count' => $e->categories_count ?? null,
            'candidates_count' => $e->candidates_count ?? null,
            'votes_total' => isset($e->votes_total) ? (int) $e->votes_total : null,
            'owner_id' => $e->owner_id,
        ];
    }

    public static function candidate(Candidate $c): array
    {
        return [
            'id' => $c->id,
            'category_id' => $c->category_id,
            'number' => (int) $c->number,
            'name' => $c->name,
            'origin' => $c->origin,
            'bio' => $c->bio,
            'photo' => $c->photo,
            'votes' => (int) $c->votes_count,
        ];
    }

    public static function feedItem(Vote $v): array
    {
        return [
            'id' => $v->id,
            'supporter' => self::publicUser($v->user, (bool) $v->is_anonymous),
            'candidate' => $v->candidate ? ['id' => $v->candidate->id, 'name' => $v->candidate->name] : null,
            'amount' => (int) $v->amount,
            'message' => $v->message,
            'created_at' => self::time($v->created_at),
        ];
    }

    public static function product(Product $p): array
    {
        return [
            'id' => $p->id,
            'slug' => $p->slug,
            'type' => $p->type,
            'type_label' => $p->typeLabel(),
            'name' => $p->name,
            'price' => (int) $p->price,
            'vote_reward' => (int) $p->vote_reward,
            'quota_label' => $p->quota_label,
            'validity_days' => $p->validity_days,
            'features' => $p->features ?? [],
            'is_featured' => (bool) $p->is_featured,
            'is_active' => (bool) $p->is_active,
            'sort' => (int) $p->sort,
        ];
    }

    public static function order(Order $o): array
    {
        return [
            'code' => $o->code,
            'status' => $o->status,
            'total' => (int) $o->total,
            'vote_reward' => (int) $o->vote_reward,
            'payment_method' => $o->payment_method,
            'payment_label' => Order::PAYMENT_METHODS[$o->payment_method] ?? $o->payment_method,
            'created_at' => self::time($o->created_at),
            'product' => $o->product ? ['slug' => $o->product->slug, 'name' => $o->product->name, 'type' => $o->product->type] : null,
        ];
    }

    public static function audit(AuditLog $l): array
    {
        return [
            'id' => $l->id,
            'action' => $l->action,
            'text' => AuditText::describe($l),
            'tone' => AuditText::tone($l->action),
            'by' => $l->user?->name,
            'created_at' => self::time($l->created_at),
        ];
    }

    /** Data akun untuk admin (nomor tetap tersamar). */
    public static function adminUser(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'role' => $u->role,
            'is_blocked' => (bool) $u->is_blocked,
            'msisdn_masked' => $u->maskedMsisdn(),
            'votes_given' => (int) ($u->votes_sum_amount ?? 0),
        ];
    }
}
