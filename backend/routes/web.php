<?php

use Illuminate\Support\Facades\Route;

// Backend ini hanya API. Halaman situs ada di proyek frontend terpisah.
Route::get('/', fn () => response()->json([
    'name' => 'by.vote API',
    'docs' => 'Lihat README bagian API. Semua endpoint ada di /api/*.',
    'frontend' => config('byvote.frontend_url'),
]));
