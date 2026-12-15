<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Event;
use App\Models\Vote;
use App\Support\Present;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Dashboard panitia: hanya event milik akun panitia itu. */
class PanitiaController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::query()
            ->where('owner_id', $request->user()->id)
            ->withCount(['categories', 'candidates'])
            ->withSum('candidates as votes_total', 'votes_count')
            ->orderByDesc('start_at')
            ->get();

        $event = $events->firstWhere('slug', $request->query('event')) ?? $events->sortByDesc('votes_total')->first();

        $hourly = [];
        $standings = [];
        if ($event) {
            $categoryIds = $event->categories()->pluck('id');
            $rows = Vote::whereIn('category_id', $categoryIds)
                ->where('created_at', '>=', now()->subHours(23)->startOfHour())
                ->get(['amount', 'created_at']);

            $hourly = collect(range(23, 0))->map(function ($h) use ($rows) {
                $start = now()->subHours($h)->startOfHour();

                return [
                    'label' => $start->format('H').'.00',
                    'value' => (int) $rows->filter(fn ($r) => $r->created_at->between($start, $start->copy()->endOfHour()))->sum('amount'),
                ];
            })->values();

            $standings = Candidate::with('category')
                ->whereIn('category_id', $categoryIds)
                ->orderBy('category_id')->orderByDesc('votes_count')->get()
                ->groupBy(fn ($c) => $c->category->name)
                ->map(fn ($rows, $name) => ['category' => $name, 'total' => (int) $rows->sum('votes_count'), 'rows' => $rows->take(5)->map(fn ($c) => Present::candidate($c))->values()])
                ->values();
        }

        return response()->json([
            'events' => $events->map(fn ($e) => Present::event($e))->values(),
            'event' => $event ? Present::event($event) : null,
            'hourly' => $hourly,
            'standings' => $standings,
        ]);
    }

    public function export(Request $request, Event $event): StreamedResponse
    {
        abort_unless($event->owner_id === $request->user()->id, 403);

        $rows = Candidate::with('category')
            ->whereHas('category', fn ($q) => $q->where('event_id', $event->id))
            ->orderBy('category_id')->orderByDesc('votes_count')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kategori', 'No', 'Kandidat', 'Asal', 'Total suara']);
            foreach ($rows as $c) {
                fputcsv($out, array_map([$this, 'csvSafe'], [$c->category->name, $c->number, $c->name, $c->origin, $c->votes_count]));
            }
            fclose($out);
        }, 'hasil-'.$event->slug.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah CSV/formula injection saat file dibuka di spreadsheet. */
    private function csvSafe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
