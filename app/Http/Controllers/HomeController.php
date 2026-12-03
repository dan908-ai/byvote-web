<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Event;
use App\Models\Product;
use App\Models\User;
use App\Models\Vote;

class HomeController extends Controller
{
    public function __invoke()
    {
        $events = Event::published()
            ->where('end_at', '>', now())
            ->withCount(['categories', 'candidates'])
            ->withSum('candidates as votes_total', 'votes_count')
            ->orderBy('start_at')
            ->take(3)
            ->get();

        $featured = Product::active()->where('type', 'paket')->orderBy('sort')->take(3)->get();
        $ballots = Product::active()->where('type', 'ballot')->orderBy('price')->get();

        // Sorot event buka dengan suara terbanyak, kategori pertamanya.
        $spotlight = $events->filter(fn ($e) => $e->isOpen())->sortByDesc('votes_total')->first();
        $spotCategory = $spotlight?->categories()->first();
        $leaders = $spotCategory
            ? $spotCategory->candidates()->with('category')->orderByDesc('votes_count')->take(4)->get()
            : collect();

        $feed = Vote::visible()->with(['user', 'candidate'])->latest('id')->take(3)->get();

        $stats = [
            'events' => Event::published()->status('buka')->count(),
            'votes' => (int) Candidate::sum('votes_count'),
            'supporters' => User::whereHas('votes')->count(),
        ];

        return view('pages.home', compact('events', 'featured', 'ballots', 'spotlight', 'spotCategory', 'leaders', 'feed', 'stats'));
    }
}
