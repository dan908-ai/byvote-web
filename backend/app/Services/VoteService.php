<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\User;
use App\Models\Vote;
use App\Models\VoteCredit;
use Illuminate\Support\Facades\DB;

class VoteService
{
    /** Batas wajar suara per akun per kategori per hari (PRD 3.4 #6). */
    public const DAILY_LIMIT = 500;

    public function __construct(private readonly ProfanityFilter $filter) {}

    /**
     * Berikan suara secara atomik: saldo (FIFO, yang paling cepat kedaluwarsa dulu)
     * berkurang dan total kandidat bertambah dalam satu transaksi database.
     */
    public function cast(User $user, Candidate $candidate, int $amount, ?string $message = null, bool $anonymous = false): Vote
    {
        if ($amount < 1) {
            throw new VoteException('Jumlah suara minimal 1.');
        }

        if ($user->is_blocked) {
            throw new VoteException('Akun kamu sedang dibekukan. Hubungi bantuan.', 'blocked');
        }

        $candidate->loadMissing('category.event');
        $event = $candidate->category->event;

        if (! $event->is_published || ! $event->isOpen()) {
            throw new VoteException(
                $event->status() === 'segera'
                    ? 'Voting belum dibuka. Mulai '.$event->start_at->locale('id')->translatedFormat('j F Y, H:i').' WIB.'
                    : 'Voting sudah ditutup. Terima kasih sudah mendukung.',
                'closed'
            );
        }

        $message = $message !== null ? trim($message) : null;
        $message = $message === '' ? null : $this->filter->clean(mb_substr($message, 0, 100));

        return DB::transaction(function () use ($user, $candidate, $amount, $message, $anonymous) {
            // Kunci baris user agar dua request bersamaan tidak memakai saldo yang sama.
            User::whereKey($user->id)->lockForUpdate()->first();

            $todayUsed = (int) Vote::where('user_id', $user->id)
                ->where('category_id', $candidate->category_id)
                ->where('created_at', '>=', now()->startOfDay())
                ->sum('amount');

            if ($todayUsed + $amount > self::DAILY_LIMIT) {
                $left = max(0, self::DAILY_LIMIT - $todayUsed);
                throw new VoteException(
                    $left === 0
                        ? 'Kamu sudah memberi '.self::DAILY_LIMIT.' suara di kategori ini hari ini. Lanjut besok, ya!'
                        : "Sisa batas harian di kategori ini tinggal {$left} suara.",
                    'daily_limit'
                );
            }

            $credits = VoteCredit::where('user_id', $user->id)
                ->usable()
                ->orderBy('expires_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($credits->sum('remaining') < $amount) {
                throw new VoteException('Suara kamu kurang. Ambil paket by.U atau ballot buat lanjut dukung.', 'insufficient');
            }

            $left = $amount;
            foreach ($credits as $credit) {
                if ($left === 0) {
                    break;
                }
                $take = min($left, $credit->remaining);
                $credit->decrement('remaining', $take);
                $left -= $take;
            }

            $vote = Vote::create([
                'user_id' => $user->id,
                'candidate_id' => $candidate->id,
                'category_id' => $candidate->category_id,
                'amount' => $amount,
                'message' => $message,
                'is_anonymous' => $anonymous,
            ]);

            Candidate::whereKey($candidate->id)->increment('votes_count', $amount);

            AuditLog::record('vote.cast', [
                'vote_id' => $vote->id,
                'candidate_id' => $candidate->id,
                'amount' => $amount,
            ], $user->id);

            return $vote;
        });
    }
}
