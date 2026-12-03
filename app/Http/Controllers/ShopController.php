<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function __invoke(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), Product::TYPES) ? $request->query('tab') : 'paket';
        $products = Product::active()->where('type', $tab)->orderBy('sort')->orderBy('price')->get();
        $ballots = Product::active()->where('type', 'ballot')->orderBy('price')->get();

        return view('pages.shop', compact('tab', 'products', 'ballots'));
    }
}
