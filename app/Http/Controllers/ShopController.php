<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function __invoke(Request $request)
    {
        $all = Product::active()->orderBy('price')->get()->groupBy('type');

        // Kartu harga: produk unggulan di tengah, seperti di Figma.
        $paket = $all->get('paket', collect())->values();
        $featured = $paket->firstWhere('is_featured', true);
        if ($paket->count() === 3 && $featured) {
            $others = $paket->reject(fn ($p) => $p->is($featured))->values();
            $paket = collect([$others[0], $featured, $others[1]]);
        }

        return view('pages.shop', [
            'paket' => $paket,
            'ballots' => $all->get('ballot', collect()),
            'kartu' => $all->get('kartu', collect()),
            'balance' => $request->user()?->voteBalance(),
            'focus' => array_key_exists($request->query('tab'), Product::TYPES) ? $request->query('tab') : null,
        ]);
    }
}
