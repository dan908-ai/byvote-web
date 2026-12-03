<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Vote;
use App\Models\VoteCredit;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $filter = in_array($request->query('filter'), ['masuk', 'keluar'], true) ? $request->query('filter') : 'semua';

        $credits = VoteCredit::where('user_id', $user->id)->latest('id')->take(30)->get();
        $votes = Vote::with('candidate')->where('user_id', $user->id)->latest('id')->take(30)->get();

        $history = collect()
            ->when($filter !== 'keluar', fn ($c) => $c->concat($credits->map(fn ($cr) => [
                'type' => 'in', 'label' => $cr->label, 'amount' => $cr->amount, 'at' => $cr->created_at, 'source' => $cr->source,
            ])))
            ->when($filter !== 'masuk', fn ($c) => $c->concat($votes->map(fn ($v) => [
                'type' => 'out', 'label' => 'Vote untuk '.$v->candidate->name, 'amount' => $v->amount, 'at' => $v->created_at, 'source' => 'vote',
            ])))
            ->sortByDesc('at')->take(30)->values();

        $balance = $user->voteBalance();
        $expiringSoon = (int) VoteCredit::where('user_id', $user->id)->usable()
            ->where('expires_at', '<=', now()->addDays(7))->sum('remaining');
        $monthIn = (int) VoteCredit::where('user_id', $user->id)->where('created_at', '>=', now()->startOfMonth())->sum('amount');
        $monthOut = (int) Vote::where('user_id', $user->id)->where('created_at', '>=', now()->startOfMonth())->sum('amount');
        $monthCandidates = Vote::where('user_id', $user->id)->where('created_at', '>=', now()->startOfMonth())->distinct()->count('candidate_id');

        $openEvents = Event::published()->status('buka')->orderBy('end_at')->take(3)->get();

        return view('pages.wallet', compact('balance', 'history', 'filter', 'expiringSoon', 'monthIn', 'monthOut', 'monthCandidates', 'openEvents'));
    }
}
