<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\VoteException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function create(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        return view('pages.checkout.create', [
            'product' => $product,
            'balance' => $request->user()->voteBalance(),
            'returnTo' => $this->safeReturn($request->query('kembali')),
        ]);
    }

    public function store(Request $request, Product $product, OrderService $orders)
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'kembali' => ['nullable', 'integer'],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran dulu.',
        ]);

        try {
            $order = $orders->checkout($request->user(), $product, $data['payment_method']);
        } catch (VoteException $e) {
            return back()->withErrors(['payment_method' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', ['order' => $order, 'kembali' => $this->safeReturn($data['kembali'] ?? null)?->id]);
    }

    public function show(Request $request, Order $order)
    {
        // Pesanan hanya bisa dilihat pemiliknya (cegah IDOR).
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load('product');

        return view('pages.checkout.show', [
            'order' => $order,
            'balance' => $request->user()->voteBalance(),
            'returnTo' => $this->safeReturn($request->query('kembali')),
        ]);
    }

    /** Kandidat tujuan setelah checkout (Flow B). Hanya id kandidat, bukan URL bebas. */
    private function safeReturn(mixed $id): ?Candidate
    {
        if (! is_numeric($id)) {
            return null;
        }

        return Candidate::with('category.event')->find((int) $id);
    }
}
