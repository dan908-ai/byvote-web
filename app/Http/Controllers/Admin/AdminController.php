<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        return view('pages.admin', [
            'products' => Product::orderBy('type')->orderBy('price')->get(),
            'messages' => Vote::with(['user', 'candidate'])->whereNotNull('message')->latest('id')->take(12)->get(),
            'logs' => AuditLog::with('user')->latest('id')->take(15)->get(),
            'flagged' => User::where('is_blocked', true)->orWhereIn('id', function ($q) {
                // Akun dengan > 3 vote dalam 1 menit terakhir dianggap pola tidak wajar.
                $q->select('user_id')->from('votes')->where('created_at', '>=', now()->subMinute())
                    ->groupBy('user_id')->havingRaw('COUNT(*) > 3');
            })->get(),
        ]);
    }

    public function toggleVote(Vote $vote)
    {
        $vote->update(['is_hidden' => ! $vote->is_hidden]);
        AuditLog::record($vote->is_hidden ? 'moderation.hide' : 'moderation.show', ['vote_id' => $vote->id]);

        return back()->with('toast', $vote->is_hidden ? 'Pesan disembunyikan dari feed.' : 'Pesan ditampilkan lagi.');
    }

    public function toggleBlock(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak bisa memblokir akun sendiri.');

        $user->forceFill(['is_blocked' => ! $user->is_blocked])->save();
        AuditLog::record($user->is_blocked ? 'user.block' : 'user.unblock', ['user_id' => $user->id]);

        return back()->with('toast', $user->is_blocked ? 'Akun dibekukan.' : 'Akun dipulihkan.');
    }
}
