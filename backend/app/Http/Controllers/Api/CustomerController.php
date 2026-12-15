<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Event;
use App\Models\Order;
use App\Models\Product;
use App\Models\Vote;
use App\Models\VoteCredit;
use App\Services\OrderService;
use App\Services\VoteException;
use App\Services\VoteService;
use App\Support\Present;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Fitur pelanggan yang butuh login: checkout, vote, Dompet Suara, akun. */
class CustomerController extends Controller
{
    public function checkout(Request $request, Product $product, OrderService $orders)
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran dulu.',
        ]);

        try {
            $order = $orders->checkout($request->user(), $product, $data['payment_method']);
        } catch (VoteException $e) {
            throw ValidationException::withMessages(['payment_method' => $e->getMessage()]);
        }

        return response()->json(['order' => Present::order($order->load('product')), 'balance' => $request->user()->voteBalance()], 201);
    }

    public function paymentMethods()
    {
        return response()->json(['methods' => collect(Order::PAYMENT_METHODS)->map(fn ($l, $k) => ['key' => $k, 'label' => $l])->values()]);
    }

    public function order(Request $request, Order $order)
    {
        // Pesanan hanya bisa dilihat pemiliknya (cegah IDOR).
        abort_unless($order->user_id === $request->user()->id, 404);

        return response()->json(['order' => Present::order($order->load('product')), 'balance' => $request->user()->voteBalance()]);
    }

    /** Info kandidat untuk alur "kembali vote" setelah checkout (Flow B). */
    public function returnTarget(Candidate $candidate)
    {
        $candidate->load('category.event');

        return response()->json([
            'id' => $candidate->id,
            'name' => $candidate->name,
            'category_id' => $candidate->category_id,
            'event_slug' => $candidate->category->event->slug,
        ]);
    }

    public function vote(Request $request, Candidate $candidate, VoteService $votes)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:'.VoteService::DAILY_LIMIT],
            'message' => ['nullable', 'string', 'max:100'],
            'anonymous' => ['nullable', 'boolean'],
        ], [
            'amount.min' => 'Jumlah suara minimal 1.',
            'amount.max' => 'Maksimal '.VoteService::DAILY_LIMIT.' suara sekali kirim.',
            'message.max' => 'Pesan dukungan maksimal 100 karakter.',
        ]);

        try {
            $votes->cast($request->user(), $candidate, (int) $data['amount'], $data['message'] ?? null, $request->boolean('anonymous'));
        } catch (VoteException $e) {
            return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], 422);
        }

        return response()->json([
            'message' => 'Mantap! '.angka($data['amount']).' suara kamu sudah masuk untuk '.$candidate->name.'.',
            'balance' => $request->user()->voteBalance(),
        ]);
    }

    public function wallet(Request $request)
    {
        $user = $request->user();
        $filter = in_array($request->query('filter'), ['masuk', 'keluar'], true) ? $request->query('filter') : 'semua';

        $credits = VoteCredit::where('user_id', $user->id)->latest('id')->take(30)->get();
        $votes = Vote::with('candidate')->where('user_id', $user->id)->latest('id')->take(30)->get();

        $history = collect()
            ->when($filter !== 'keluar', fn ($c) => $c->concat($credits->map(fn ($cr) => [
                'type' => 'in', 'label' => $cr->label, 'amount' => (int) $cr->amount, 'at' => $cr->created_at, 'source' => $cr->source,
            ])))
            ->when($filter !== 'masuk', fn ($c) => $c->concat($votes->map(fn ($v) => [
                'type' => 'out', 'label' => 'Vote untuk '.$v->candidate->name, 'amount' => (int) $v->amount, 'at' => $v->created_at, 'source' => 'vote',
            ])))
            ->sortByDesc('at')->take(30)->values()
            ->map(fn ($h) => ['at' => Present::time($h['at'])] + $h);

        $month = now()->startOfMonth();

        return response()->json([
            'balance' => $user->voteBalance(),
            'expiring_soon' => (int) VoteCredit::where('user_id', $user->id)->usable()->where('expires_at', '<=', now()->addDays(7))->sum('remaining'),
            'month_in' => (int) VoteCredit::where('user_id', $user->id)->where('created_at', '>=', $month)->sum('amount'),
            'month_out' => (int) Vote::where('user_id', $user->id)->where('created_at', '>=', $month)->sum('amount'),
            'month_candidates' => Vote::where('user_id', $user->id)->where('created_at', '>=', $month)->distinct()->count('candidate_id'),
            'history' => $history,
            'open_events' => Event::published()->status('buka')->orderBy('end_at')->take(3)->get()->map(fn ($e) => Present::event($e))->values(),
        ]);
    }

    public function account(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => Present::me($user),
            'orders' => $user->orders()->with('product')->latest('id')->take(10)->get()->map(fn ($o) => Present::order($o))->values(),
            'votes' => Vote::with('candidate.category.event')->where('user_id', $user->id)->latest('id')->take(10)->get()->map(fn ($v) => [
                'id' => $v->id,
                'amount' => (int) $v->amount,
                'created_at' => Present::time($v->created_at),
                'candidate' => ['id' => $v->candidate->id, 'name' => $v->candidate->name],
                'event' => ['slug' => $v->candidate->category->event->slug, 'name' => $v->candidate->category->event->name],
            ])->values(),
        ]);
    }

    public function updateAccount(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[\pL\pN .\'-]+$/u'],
            'hide_name' => ['nullable', 'boolean'],
        ], [
            'name.regex' => 'Nama hanya boleh berisi huruf, angka, spasi, titik, petik, dan tanda hubung.',
        ]);

        $request->user()->update(['name' => $data['name'], 'hide_name' => $request->boolean('hide_name')]);

        return response()->json(['user' => Present::me($request->user()), 'message' => 'Profil kamu sudah diperbarui.']);
    }
}
