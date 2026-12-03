<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public const SECTIONS = [
        'ringkasan' => ['Ringkasan', 'home'],
        'konversi' => ['Aturan konversi', 'sliders'],
        'moderasi' => ['Moderasi pesan', 'message'],
        'audit' => ['Audit log', 'shield'],
        'akun' => ['Akun ditandai', 'eye-off'],
        'event' => ['Kelola event', 'calendar'],
    ];

    public function index(Request $request, string $section = 'ringkasan')
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        $data = match ($section) {
            'ringkasan' => $this->summary(),
            'konversi' => ['products' => Product::orderBy('type')->orderBy('price')->get()],
            'moderasi' => $this->moderation($request),
            'audit' => $this->audit($request),
            'akun' => $this->accounts($request),
            'event' => ['events' => Event::withCount('candidates')->with('owner')->latest('start_at')->get()],
        };

        return view('pages.admin.'.$section, $data + self::shell($section));
    }

    /** Data bersama untuk sidebar admin. */
    public static function shell(string $section): array
    {
        return [
            'section' => $section,
            'pending' => Vote::where('message', '<>', '')->where('is_hidden', false)->where('created_at', '>=', now()->subDay())->count(),
            'flaggedCount' => (new self)->flaggedQuery()->count(),
        ];
    }

    private function summary(): array
    {
        $paid = Order::where('status', 'paid');
        $days = collect(range(13, 0))->map(fn ($d) => now()->subDays($d)->startOfDay());
        $perDay = Vote::where('created_at', '>=', $days->first())
            ->selectRaw('date(created_at) as d, SUM(amount) as total')->groupBy('d')->pluck('total', 'd');

        return [
            'kpi' => [
                ['Total suara masuk', (int) Vote::sum('amount'), 'ballot', null],
                ['Transaksi sukses', (clone $paid)->count(), 'store', null],
                ['Pendapatan', (int) (clone $paid)->sum('total'), 'wallet', 'rp'],
                ['Pengguna aktif', User::where('role', 'user')->count(), 'users', null],
            ],
            'chart' => $days->map(fn ($d) => ['label' => $d->format('d/m'), 'value' => (int) ($perDay[$d->toDateString()] ?? 0)]),
            'mix' => Order::where('orders.status', 'paid')->join('products', 'products.id', '=', 'orders.product_id')
                ->selectRaw('products.type as type, COUNT(*) as n, SUM(orders.vote_reward) as votes')->groupBy('products.type')->get(),
            'topEvents' => Event::withSum('candidates as votes', 'votes_count')->orderByDesc('votes')->take(4)->get(),
            'logs' => AuditLog::with('user')->latest('id')->take(5)->get(),
            'queue' => Vote::with(['user', 'candidate'])->where('message', '<>', '')->where('is_hidden', false)->latest('id')->take(3)->get(),
        ];
    }

    private function moderation(Request $request): array
    {
        $filter = $request->query('filter', 'semua');
        $q = Vote::with(['user', 'candidate'])->where('message', '<>', '')->latest('id');
        if ($filter === 'tersembunyi') {
            $q->where('is_hidden', true);
        } elseif ($filter === 'tampil') {
            $q->where('is_hidden', false);
        }

        return ['messages' => $q->paginate(12)->withQueryString(), 'filter' => $filter];
    }

    private function audit(Request $request): array
    {
        $action = $request->query('aksi');

        return [
            'logs' => AuditLog::with('user')->when($action, fn ($q) => $q->where('action', 'like', $action.'%'))
                ->latest('id')->paginate(20)->withQueryString(),
            'actions' => AuditLog::query()->selectRaw("substr(action, 1, instr(action || '.', '.') - 1) as a")->distinct()->pluck('a'),
            'action' => $action,
        ];
    }

    private function accounts(Request $request): array
    {
        $term = trim((string) $request->query('q'));

        return [
            'flagged' => $this->flaggedQuery()->withSum('votes', 'amount')->get(),
            'users' => $term === '' ? collect() : User::where('name', 'like', "%$term%")->orWhere('msisdn', 'like', "%$term%")
                ->withSum('votes', 'amount')->take(10)->get(),
            'term' => $term,
        ];
    }

    private function flaggedQuery()
    {
        // Dibekukan, atau > 3 vote dalam 1 menit terakhir (pola tidak wajar).
        return User::where('is_blocked', true)->orWhereIn('id', function ($q) {
            $q->select('user_id')->from('votes')->where('created_at', '>=', now()->subMinute())
                ->groupBy('user_id')->havingRaw('COUNT(*) > 3');
        });
    }

    public function updateProducts(Request $request)
    {
        $data = $request->validate([
            'products' => ['required', 'array'],
            'products.*.vote_reward' => ['required', 'integer', 'min:2', 'max:1000'],
            'products.*.is_active' => ['sometimes', 'boolean'],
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

        return back()->with('toast', $changes ? count($changes).' aturan konversi diperbarui.' : 'Tidak ada perubahan.');
    }

    public function toggleEvent(Event $event)
    {
        $event->update(['is_published' => ! $event->is_published]);
        AuditLog::record($event->is_published ? 'event.publish' : 'event.unpublish', ['event' => $event->name]);

        return back()->with('toast', $event->is_published ? 'Event ditayangkan.' : 'Event disembunyikan dari publik.');
    }

    public function toggleVote(Vote $vote)
    {
        $vote->update(['is_hidden' => ! $vote->is_hidden]);
        AuditLog::record($vote->is_hidden ? 'moderation.hide' : 'moderation.show', ['vote_id' => $vote->id]);

        return back()->with('toast', $vote->is_hidden ? 'Pesan disembunyikan dari feed.' : 'Pesan ditampilkan lagi.');
    }

    public function toggleBlock(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak bisa memblokir akun sendiri.');

        $user->forceFill(['is_blocked' => ! $user->is_blocked])->save();
        AuditLog::record($user->is_blocked ? 'user.block' : 'user.unblock', ['user_id' => $user->id]);

        return back()->with('toast', $user->is_blocked ? 'Akun dibekukan.' : 'Akun dipulihkan.');
    }
}
