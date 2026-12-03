<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Category;
use App\Models\Event;
use App\Models\Vote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['buka', 'segera', 'selesai'], true)
            ? $request->query('status') : 'semua';
        $q = trim((string) $request->query('q', ''));

        $events = Event::published()
            ->status($status)
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $like = '%'.mb_substr($q, 0, 60).'%';
                $w->where('name', 'like', $like)
                    ->orWhere('organizer', 'like', $like)
                    ->orWhere('location', 'like', $like);
            }))
            ->withCount(['categories', 'candidates'])
            ->withSum('candidates as votes_total', 'votes_count')
            ->orderByRaw('CASE WHEN end_at > ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('start_at')
            ->paginate(9)
            ->withQueryString();

        return view('pages.events.index', compact('events', 'status', 'q'));
    }

    public function show(Request $request, Event $event)
    {
        abort_unless($event->is_published, 404);

        $categories = $event->categories()
            ->withCount('candidates')
            ->withSum('candidates as votes_total', 'votes_count')
            ->get();

        $active = $categories->firstWhere('id', (int) $request->query('kategori')) ?? $categories->first();
        $tab = in_array($request->query('tab'), ['info', 'arena', 'klasemen'], true) ? $request->query('tab') : 'arena';

        $candidates = $active
            ? $active->candidates()->orderByDesc('votes_count')->orderBy('number')->get()
            : collect();
        $ranked = $candidates->values();
        $total = max(1, (int) $candidates->sum('votes_count'));

        $feed = $active ? $this->feed($active) : collect();
        $topSupporters = $active ? $this->topSupporters($active) : collect();

        $myVotes = $request->user() && $active
            ? Vote::where('user_id', $request->user()->id)->where('category_id', $active->id)
                ->selectRaw('candidate_id, SUM(amount) as total')->groupBy('candidate_id')->pluck('total', 'candidate_id')
            : collect();

        return view('pages.events.show', compact('event', 'categories', 'active', 'tab', 'candidates', 'ranked', 'total', 'feed', 'topSupporters', 'myVotes'));
    }

    public function candidate(Request $request, Event $event, Candidate $candidate)
    {
        $candidate->load('category');
        abort_unless($event->is_published && $candidate->category->event_id === $event->id, 404);

        $rank = Candidate::where('category_id', $candidate->category_id)
            ->where('votes_count', '>', $candidate->votes_count)->count() + 1;
        $categoryTotal = max(1, (int) Candidate::where('category_id', $candidate->category_id)->sum('votes_count'));

        $messages = Vote::visible()->with('user')->where('candidate_id', $candidate->id)
            ->whereNotNull('message')->latest('id')->take(6)->get();

        $supporters = Vote::query()
            ->where('candidate_id', $candidate->id)
            ->where('is_anonymous', false)
            ->select('user_id', DB::raw('SUM(amount) as total'))
            ->groupBy('user_id')->orderByDesc('total')->take(5)
            ->with('user')->get();

        return view('pages.events.candidate', compact('event', 'candidate', 'rank', 'categoryTotal', 'messages', 'supporters'));
    }

    /** Data live untuk polling ringan (leaderboard + feed). */
    public function live(Request $request, Event $event): JsonResponse
    {
        abort_unless($event->is_published, 404);
        $category = Category::where('event_id', $event->id)->findOrFail((int) $request->query('kategori'));

        $candidates = $category->candidates()->get(['id', 'votes_count']);
        $total = max(1, (int) $candidates->sum('votes_count'));

        return response()->json([
            'total' => (int) $candidates->sum('votes_count'),
            'candidates' => $candidates->map(fn ($c) => [
                'id' => $c->id,
                'votes' => (int) $c->votes_count,
                'votes_label' => angka($c->votes_count),
                'pct' => round($c->votes_count / $total * 100),
            ]),
            'feed' => $this->feed($category)->map(fn (Vote $v) => [
                'id' => $v->id,
                'name' => $v->supporterName(),
                'candidate' => $v->candidate->name,
                'amount' => $v->amount,
                'message' => $v->message,
                'ago' => $v->created_at->locale('id')->diffForHumans(),
            ]),
        ])->header('Cache-Control', 'no-store');
    }

    private function feed(Category $category)
    {
        return Vote::visible()->with(['user', 'candidate'])
            ->where('category_id', $category->id)
            ->latest('id')->take(5)->get();
    }

    private function topSupporters(Category $category)
    {
        return Vote::query()
            ->where('category_id', $category->id)
            ->where('is_anonymous', false)
            ->select('user_id', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as times'))
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->take(10)
            ->with('user')
            ->get();
    }
}
