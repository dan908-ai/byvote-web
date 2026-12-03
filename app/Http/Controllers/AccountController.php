<?php

namespace App\Http\Controllers;

use App\Models\Vote;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('pages.account', [
            'user' => $user,
            'orders' => $user->orders()->with('product')->latest('id')->take(10)->get(),
            'votes' => Vote::with('candidate.category.event')->where('user_id', $user->id)->latest('id')->take(10)->get(),
            'balance' => $user->voteBalance(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[\pL\pN .\'-]+$/u'],
            'hide_name' => ['nullable', 'boolean'],
        ], [
            'name.regex' => 'Nama hanya boleh berisi huruf, angka, spasi, titik, petik, dan tanda hubung.',
        ]);

        $request->user()->update([
            'name' => $data['name'],
            'hide_name' => $request->boolean('hide_name'),
        ]);

        return back()->with('toast', 'Profil kamu sudah diperbarui.');
    }
}
