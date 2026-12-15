<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use App\Models\User;
use App\Models\Vote;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Endpoint publik (tanpa login). Login opsional dibaca lewat guard sanctum. */
class PublicController extends Controller
{
    public function home()
    {
        $events = Event::published()
            ->where('end_at', '>', now())
            ->withCount(['categories', 'candidates'])
            ->withSum('candidates as votes_total', 'votes_count')
            ->orderBy('start_at')
            ->take(3)
            ->get();

        // Sorot event buka dengan suara terbanyak, kategori pertamanya.
        $spotlight = $events->filter(fn ($e) => $e->isOpen())->sortByDesc('votes_total')->first();
        $spotCategory = $spotlight?->categories()->first();
        $leaders = $spotCategory
            ? $spotCategory->candidates()->orderByDesc('votes_count')->take(4)->get()
            : collect();

        return response()->json([
            'events' => $events->map(fn ($e) => Present::event($e))->values(),
            'ballots' => Product::active()->where('type', 'ballot')->orderBy('price')->get()->map(fn ($p) => Present::product($p))->values(),
            'spotlight' => $spotlight ? ['slug' => $spotlight->slug, 'name' => $spotlight->name] : null,
            'spot_category' => $spotCategory?->name,
            'leaders' => $leaders->map(fn ($c) => Present::candidate($c))->values(),
            'feed' => Vote::visible()->with(['user', 'candidate'])->latest('id')->take(3)->get()->map(fn ($v) => Present::feedItem($v))->values(),
            'stats' => [
                'events' => Event::published()->status('buka')->count(),
                'votes' => (int) Candidate::sum('votes_count'),
                'supporters' => User::whereHas('votes')->count(),
            ],
        ]);
    }

    public function events(Request $request)
    {
        $status = in_array($request->query('status'), ['buka', 'segera', 'selesai'], true) ? $request->query('status') : 'semua';
        $q = trim((string) $request->query('q', ''));

        $page = Event::published()
            ->status($status)
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $like = '%'.mb_strtolower(mb_substr($q, 0, 60)).'%';
                $w->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(organizer) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$like]);
            }))
            ->withCount(['categories', 'candidates'])
            ->withSum('candidates as votes_total', 'votes_count')
            ->orderByRaw('CASE WHEN end_at > ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('start_at')
            ->paginate(9);

        return response()->json([
            'data' => collect($page->items())->map(fn ($e) => Present::event($e))->values(),
            'meta' => ['page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** Detail event + arena kategori aktif (kandidat, feed, top pendukung, suara saya). */
    public function event(Request $request, Event $event)
    {
        abort_unless($event->is_published, 404);

        $categories = $event->categories()
            ->withCount('candidates')
            ->withSum('candidates as votes_total', 'votes_count')
            ->get();
        $active = $categories->firstWhere('id', (int) $request->query('kategori')) ?? $categories->first();

        $candidates = $active
            ? $active->candidates()->orderByDesc('votes_count')->orderBy('number')->get()
            : collect();

        $user = $request->user('sanctum');
        $myVotes = $user && $active
            ? Vote::where('user_id', $user->id)->where('category_id', $active->id)
                ->selectRaw('candidate_id, SUM(amount) as total')->groupBy('candidate_id')->pluck('total', 'candidate_id')
            : collect();

        return response()->json([
            'event' => Present::event($event),
            'categories' => $categories->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name,
                'candidates_count' => (int) $c->candidates_count,
                'votes_total' => (int) ($c->votes_total ?? 0),
            ])->values(),
            'active_category' => $active?->id,
            'candidates' => $candidates->map(fn ($c) => Present::candidate($c) + ['my_votes' => (int) ($myVotes[$c->id] ?? 0)])->values(),
            'feed' => $active ? $this->feed($active) : [],
            'top_supporters' => $active ? $this->topSupporters($active) : [],
        ]);
    }

    public function candidate(Event $event, Candidate $candidate)
    {
        $candidate->load('category');
        abort_unless($event->is_published && $candidate->category->event_id === $event->id, 404);

        $rank = Candidate::where('category_id', $candidate->category_id)
            ->where('votes_count', '>', $candidate->votes_count)->count() + 1;
        $categoryTotal = (int) Candidate::where('category_id', $candidate->category_id)->sum('votes_count');

        $messages = Vote::visible()->with('user')->where('candidate_id', $candidate->id)
            ->whereNotNull('message')->latest('id')->take(6)->get();

        $supporters = Vote::query()
            ->where('candidate_id', $candidate->id)
            ->where('is_anonymous', false)
            ->select('user_id', DB::raw('SUM(amount) as total'))
            ->groupBy('user_id')->orderByDesc('total')->take(5)
            ->with('user')->get();

        return response()->json([
            'event' => Present::event($event),
            'candidate' => Present::candidate($candidate) + ['category_name' => $candidate->category->name],
            'rank' => $rank,
            'category_total' => $categoryTotal,
            'messages' => $messages->map(fn ($v) => Present::feedItem($v))->values(),
            'supporters' => $supporters->map(fn ($s) => Present::publicUser($s->user) + ['total' => (int) $s->total])->values(),
        ]);
    }

    /** Data live untuk polling ringan (klasemen + feed). */
    public function live(Request $request, Event $event): JsonResponse
    {
        abort_unless($event->is_published, 404);
        $category = Category::where('event_id', $event->id)->findOrFail((int) $request->query('kategori'));
        $candidates = $category->candidates()->get(['id', 'votes_count']);

        return response()->json([
            'total' => (int) $candidates->sum('votes_count'),
            'candidates' => $candidates->map(fn ($c) => ['id' => $c->id, 'votes' => (int) $c->votes_count])->values(),
            'feed' => $this->feed($category),
        ])->header('Cache-Control', 'no-store');
    }

    public function shop()
    {
        $all = Product::active()->orderBy('price')->get()->groupBy('type');

        // Produk unggulan di tengah, seperti di Figma.
        $paket = $all->get('paket', collect())->values();
        $featured = $paket->firstWhere('is_featured', true);
        if ($paket->count() === 3 && $featured) {
            $others = $paket->reject(fn ($p) => $p->is($featured))->values();
            $paket = collect([$others[0], $featured, $others[1]]);
        }

        $map = fn ($c) => $c->map(fn ($p) => Present::product($p))->values();

        return response()->json([
            'paket' => $map($paket),
            'ballot' => $map($all->get('ballot', collect())),
            'kartu' => $map($all->get('kartu', collect())),
        ]);
    }

    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);

        return response()->json(['product' => Present::product($product)]);
    }

    private function feed(Category $category): array
    {
        return Vote::visible()->with(['user', 'candidate'])
            ->where('category_id', $category->id)
            ->latest('id')->take(5)->get()
            ->map(fn ($v) => Present::feedItem($v))->values()->all();
    }

    private function topSupporters(Category $category): array
    {
        return Vote::query()
            ->where('category_id', $category->id)
            ->where('is_anonymous', false)
            ->select('user_id', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as times'))
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->take(10)
            ->with('user')
            ->get()
            ->map(fn ($s) => Present::publicUser($s->user) + ['total' => (int) $s->total, 'times' => (int) $s->times])
            ->values()->all();
    }
}
