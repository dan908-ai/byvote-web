<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vote;
use App\Support\AuditText;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Super admin: ringkasan, konversi produk, moderasi, audit, akun, event. */
class AdminController extends Controller
{
    /** Angka badge di sidebar admin. */
    public function counts()
    {
        return response()->json([
            'pending' => Vote::where('message', '<>', '')->where('is_hidden', false)->where('created_at', '>=', now()->subDay())->count(),
            'flagged' => $this->flaggedQuery()->count(),
        ]);
    }

    public function summary()
    {
        $paid = Order::where('status', 'paid');
        $days = collect(range(13, 0))->map(fn ($d) => now()->subDays($d)->startOfDay());
        $perDay = Vote::where('created_at', '>=', $days->first())->get(['amount', 'created_at'])
            ->groupBy(fn ($v) => $v->created_at->toDateString())->map(fn ($g) => $g->sum('amount'));

        return response()->json([
            'kpi' => [
                ['label' => 'Total suara masuk', 'value' => (int) Vote::sum('amount'), 'icon' => 'ballot', 'fmt' => null],
                ['label' => 'Transaksi sukses', 'value' => (clone $paid)->count(), 'icon' => 'store', 'fmt' => null],
                ['label' => 'Pendapatan', 'value' => (int) (clone $paid)->sum('total'), 'icon' => 'wallet', 'fmt' => 'rp'],
                ['label' => 'Pengguna aktif', 'value' => User::where('role', 'user')->count(), 'icon' => 'users', 'fmt' => null],
            ],
            'chart' => $days->map(fn ($d) => ['label' => $d->format('d/m'), 'value' => (int) ($perDay[$d->toDateString()] ?? 0)])->values(),
            'mix' => Order::where('orders.status', 'paid')->join('products', 'products.id', '=', 'orders.product_id')
                ->selectRaw('products.type as type, COUNT(*) as n, SUM(orders.vote_reward) as votes')->groupBy('products.type')->get()
                ->map(fn ($m) => ['type' => $m->type, 'n' => (int) $m->n, 'votes' => (int) $m->votes])->values(),
            'top_events' => Event::withSum('candidates as votes', 'votes_count')->orderByDesc('votes')->take(4)->get()
                ->map(fn ($e) => ['name' => $e->name, 'votes' => (int) $e->votes])->values(),
            'logs' => AuditLog::with('user')->latest('id')->take(5)->get()->map(fn ($l) => Present::audit($l))->values(),
            'queue' => Vote::with(['user', 'candidate'])->where('message', '<>', '')->where('is_hidden', false)->latest('id')->take(3)->get()
                ->map(fn ($v) => ['by' => $v->user?->name, 'candidate' => $v->candidate->name, 'message' => $v->message])->values(),
        ]);
    }

    public function moderation(Request $request)
    {
        $filter = $request->query('filter', 'semua');
        $q = Vote::with(['user', 'candidate'])->where('message', '<>', '')->latest('id');
        if ($filter === 'tersembunyi') {
            $q->where('is_hidden', true);
        } elseif ($filter === 'tampil') {
            $q->where('is_hidden', false);
        }
        $page = $q->paginate(12);

        return response()->json([
            'data' => collect($page->items())->map(fn ($v) => [
                'id' => $v->id,
                'by' => $v->is_anonymous ? 'Pendukung rahasia' : $v->user?->name,
                'avatar' => $v->is_anonymous ? null : $v->user?->avatar,
                'candidate' => $v->candidate->name,
                'amount' => (int) $v->amount,
                'message' => $v->message,
                'is_hidden' => (bool) $v->is_hidden,
                'risky' => (bool) preg_match('/(curang|http|www\.|promo|bio|anjing|bodoh)/i', (string) $v->message),
                'created_at' => Present::time($v->created_at),
            ])->values(),
            'meta' => ['page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ]);
    }

    public function audit(Request $request)
    {
        $action = $request->query('aksi');
        $page = AuditLog::with('user')->when($action, fn ($q) => $q->where('action', 'like', $action.'%'))->latest('id')->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn ($l) => Present::audit($l))->values(),
            'meta' => ['page' => $page->currentPage(), 'last_page' => $page->lastPage()],
            'actions' => AuditLog::query()->distinct()->pluck('action')
                ->map(fn ($a) => Str::before($a, '.'))->unique()->sort()->values()
                ->map(fn ($a) => ['key' => $a, 'label' => AuditText::LABELS[$a] ?? $a])->values(),
        ]);
    }

    public function accounts(Request $request)
    {
        $term = trim((string) $request->query('q'));
        $like = '%'.mb_strtolower($term).'%';

        return response()->json([
            'flagged' => $this->flaggedQuery()->withSum('votes', 'amount')->get()->map(fn ($u) => Present::adminUser($u))->values(),
            'users' => $term === '' ? [] : User::whereRaw('LOWER(name) LIKE ?', [$like])->orWhere('msisdn', 'like', '%'.preg_replace('/\D/', '', $term).'%')
                ->withSum('votes', 'amount')->take(10)->get()->map(fn ($u) => Present::adminUser($u))->values(),
        ]);
    }

    private function flaggedQuery()
    {
        // Dibekukan, atau > 3 vote dalam 1 menit terakhir (pola tidak wajar).
        return User::where('is_blocked', true)->orWhereIn('id', function ($q) {
            $q->select('user_id')->from('votes')->where('created_at', '>=', now()->subMinute())
                ->groupBy('user_id')->havingRaw('COUNT(*) > 3');
        });
    }

    public function toggleBlock(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak bisa memblokir akun sendiri.');

        $user->forceFill(['is_blocked' => ! $user->is_blocked])->save();
        if ($user->is_blocked) {
            $user->tokens()->delete();
        }
        AuditLog::record($user->is_blocked ? 'user.block' : 'user.unblock', ['user_id' => $user->id]);

        return response()->json(['message' => $user->is_blocked ? 'Akun dibekukan.' : 'Akun dipulihkan.']);
    }

    public function toggleVote(Vote $vote)
    {
        $vote->update(['is_hidden' => ! $vote->is_hidden]);
        AuditLog::record($vote->is_hidden ? 'moderation.hide' : 'moderation.show', ['vote_id' => $vote->id]);

        return response()->json(['message' => $vote->is_hidden ? 'Pesan disembunyikan dari feed.' : 'Pesan ditampilkan lagi.']);
    }

    /* ---------- Produk / aturan konversi ---------- */

    public function products()
    {
        return response()->json([
            'products' => Product::orderBy('type')->orderBy('price')->get()->map(fn ($p) => Present::product($p))->values(),
            'types' => collect(Product::TYPES)->map(fn ($l, $k) => ['key' => $k, 'label' => $l])->values(),
        ]);
    }

    public function updateProducts(Request $request)
    {
        $data = $request->validate([
            'products' => ['required', 'array'],
            'products.*.vote_reward' => ['required', 'integer', 'min:2', 'max:1000'],
            'products.*.is_active' => ['sometimes', 'boolean'],
        ], [
            'products.*.vote_reward.min' => 'Suara per produk minimal 2.',
            'products.*.vote_reward.max' => 'Suara per produk maksimal 1.000.',
        ]);

        $changes = [];
        DB::transaction(function () use ($data, &$changes) {
            foreach (Product::whereIn('id', array_keys($data['products']))->get() as $p) {
                $row = $data['products'][$p->id];
                $before = [$p->vote_reward, $p->is_active];
                $p->update(['vote_reward' => (int) $row['vote_reward'], 'is_active' => (bool) ($row['is_active'] ?? false)]);
                if ($before !== [$p->vote_reward, $p->is_active]) {
                    $changes[] = ['product' => $p->name, 'from' => $before[0], 'to' => $p->vote_reward, 'active' => $p->is_active];
                }
            }
        });

        foreach ($changes as $c) {
            AuditLog::record('conversion.update', $c);
        }

        return response()->json(['message' => $changes ? count($changes).' aturan konversi diperbarui.' : 'Tidak ada perubahan.']);
    }

    public function saveProduct(Request $request, ?Product $product = null)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Product::TYPES))],
            'name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'vote_reward' => ['required', 'integer', 'min:2', 'max:1000'],
            'quota_label' => ['nullable', 'string', 'max:30'],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'features' => ['nullable', 'string', 'max:600'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['features'] = collect(preg_split('/\r?\n/', $data['features'] ?? ''))->map(fn ($f) => trim($f))->filter()->values()->all();
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        $isNew = ! $product?->exists;
        $product ??= new Product;
        if ($isNew) {
            $data['slug'] = $this->slug(Product::class, $data['name']);
        }
        $product->fill($data)->save();
        AuditLog::record($isNew ? 'conversion.create' : 'conversion.edit', ['product' => $product->name, 'to' => $product->vote_reward]);

        return response()->json(['product' => Present::product($product), 'message' => $isNew ? 'Produk baru ditambahkan.' : 'Produk diperbarui.'], $isNew ? 201 : 200);
    }

    public function deleteProduct(Product $product)
    {
        if ($product->orders()->exists()) {
            $product->update(['is_active' => false]);

            return response()->json(['message' => 'Produk sudah punya transaksi, jadi dinonaktifkan saja.']);
        }
        AuditLog::record('conversion.delete', ['product' => $product->name]);
        $product->delete();

        return response()->json(['message' => 'Produk dihapus.']);
    }

    /* ---------- Event ---------- */

    public function events()
    {
        return response()->json([
            'events' => Event::withCount('candidates')->with('owner')->latest('start_at')->get()
                ->map(fn ($e) => Present::event($e) + ['owner_name' => $e->owner?->name])->values(),
            'owners' => User::where('role', User::ROLE_PANITIA)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function saveEvent(Request $request, ?Event $event = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'organizer' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'rules' => ['nullable', 'string', 'max:2000'],
            'theme' => ['required', Rule::in(['blue', 'pink', 'navy'])],
            'owner_id' => ['nullable', Rule::exists('users', 'id')->where('role', User::ROLE_PANITIA)],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'announced_at' => ['nullable', 'date', 'after_or_equal:end_at'],
        ]);
        $data['is_published'] = $request->boolean('is_published');

        $isNew = ! $event?->exists;
        $event ??= new Event;
        if ($isNew) {
            $data['slug'] = $this->slug(Event::class, $data['name']);
        }
        $event->fill($data)->save();
        AuditLog::record($isNew ? 'event.create' : 'event.edit', ['event' => $event->name]);

        return response()->json(['event' => Present::event($event), 'message' => $isNew ? 'Event baru dibuat.' : 'Event diperbarui.'], $isNew ? 201 : 200);
    }

    public function toggleEvent(Event $event)
    {
        $event->update(['is_published' => ! $event->is_published]);
        AuditLog::record($event->is_published ? 'event.publish' : 'event.unpublish', ['event' => $event->name]);

        return response()->json(['message' => $event->is_published ? 'Event ditayangkan.' : 'Event disembunyikan dari publik.']);
    }

    public function deleteEvent(Event $event)
    {
        AuditLog::record('event.delete', ['event' => $event->name]);
        $event->delete();

        return response()->json(['message' => 'Event dihapus beserta kandidat dan suaranya.']);
    }

    private function slug(string $model, string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        for ($i = 2; $model::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
