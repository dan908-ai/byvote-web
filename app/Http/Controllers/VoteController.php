<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Services\VoteException;
use App\Services\VoteService;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    public function store(Request $request, Candidate $candidate, VoteService $votes)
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

        $candidate->load('category.event');
        $back = route('events.show', ['event' => $candidate->category->event, 'kategori' => $candidate->category_id]);

        try {
            $votes->cast($request->user(), $candidate, (int) $data['amount'], $data['message'] ?? null, $request->boolean('anonymous'));
        } catch (VoteException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], 422);
            }

            return redirect($back)->with('vote_error', $e->getMessage())->with('vote_error_reason', $e->reason)
                ->with('vote_error_candidate', $candidate->id);
        }

        $msg = 'Mantap! '.angka($data['amount']).' suara kamu sudah masuk untuk '.$candidate->name.'.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $msg, 'balance' => $request->user()->voteBalance()]);
        }

        return redirect($back)->with('toast', $msg);
    }
}
