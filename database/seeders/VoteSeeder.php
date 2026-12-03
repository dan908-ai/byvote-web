<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vote;
use App\Models\VoteCredit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Data demo yang konsisten: setiap suara yang diberikan berasal dari kredit hasil pembelian,
 * dan total kandidat = jumlah tabel votes.
 */
class VoteSeeder extends Seeder
{
    private const MESSAGES = [
        'Gaskeun, juara pasti!', 'Semangat terus, kami dukung!', 'Bangga sama kamu!', 'Semoga menang ya!',
        'Satu sekolah dukung kalian!', 'Tampil maksimal, jangan grogi.', 'Dari Cimahi untuk kalian!',
        'Kamu keren banget kemarin.', 'Lanjutkan, kampus bangga!', 'Ayo kejar posisi satu!',
    ];

    public function run(): void
    {
        mt_srand(2026);
        $now = now();

        $users = User::where('role', User::ROLE_USER)->get()->values();
        $amounts = [2, 2, 5, 5, 10, 10, 10, 20, 20, 50, 100];
        $spent = [];
        $rows = [];

        $categories = Category::with(['event', 'candidates' => fn ($q) => $q->orderBy('number')])->get();
        foreach ($categories as $category) {
            $event = $category->event;
            if ($event->start_at->isFuture()) {
                continue;
            }

            $to = $event->end_at->min($now->copy()->subMinutes(2));
            $from = $event->start_at->max($to->copy()->subDays(3));
            $candidates = $category->candidates->values();
            // Bobot menurun supaya klasemen terlihat realistis.
            $weights = $candidates->keys()->map(fn ($i) => max(1, 12 - $i * 2))->all();
            $n = $event->end_at->isPast() ? 45 : 70;

            for ($i = 0; $i < $n; $i++) {
                $user = $users[mt_rand(0, $users->count() - 1)];
                $candidate = $candidates[$this->weighted($weights)];
                $amount = $amounts[mt_rand(0, count($amounts) - 1)];
                $at = Carbon::createFromTimestamp(mt_rand($from->timestamp, $to->timestamp));

                $rows[] = [
                    'user_id' => $user->id,
                    'candidate_id' => $candidate->id,
                    'category_id' => $category->id,
                    'amount' => $amount,
                    'message' => mt_rand(0, 100) < 45 ? self::MESSAGES[mt_rand(0, count(self::MESSAGES) - 1)] : null,
                    'is_anonymous' => mt_rand(0, 100) < 12,
                    'created_at' => $at,
                ];
                $spent[$user->id] = ($spent[$user->id] ?? 0) + $amount;
            }
        }

        usort($rows, fn ($a, $b) => $a['created_at'] <=> $b['created_at']);
        foreach (array_chunk($rows, 200) as $chunk) {
            Vote::insert($chunk);
        }

        $this->fundWallets($users, $spent);

        foreach (Candidate::all() as $c) {
            $c->forceFill(['votes_count' => (int) Vote::where('candidate_id', $c->id)->sum('amount')])->saveQuietly();
        }

        AuditLog::create(['action' => 'seed.demo', 'payload' => ['votes' => count($rows)], 'ip' => '127.0.0.1']);
    }

    /** Buat pesanan + kredit yang cukup untuk menutup suara terpakai, lalu kurangi FIFO. */
    private function fundWallets($users, array $spent): void
    {
        $products = Product::all()->keyBy('slug');
        $raka = $users->firstWhere('msisdn', '6281234560001');
        $methods = array_keys(Order::PAYMENT_METHODS);

        foreach ($users as $user) {
            $need = ($spent[$user->id] ?? 0) + ($user->is($raka) ? 21 : mt_rand(0, 12));
            $got = 0;
            $credits = [];
            $day = 20;

            // Sambutan kartu perdana untuk setiap akun.
            $credits[] = $this->credit($user, null, 'bonus', 'Suara sambutan', 2, now()->subDays(30));
            $got += 2;

            while ($got < $need) {
                $slug = match (true) {
                    $need - $got > 80 => 'ballot-ultimate',
                    $need - $got > 30 => 'ballot-super-fan',
                    $need - $got > 8 => mt_rand(0, 1) ? 'paket-60gb' : 'ballot-fan',
                    default => mt_rand(0, 1) ? 'paket-25gb' : 'paket-10gb',
                };
                $p = $products[$slug];
                $at = now()->subDays($day)->subMinutes(mt_rand(0, 600));
                $day = max(4, $day - mt_rand(1, 3));

                $order = Order::create([
                    'code' => (string) Str::ulid(),
                    'user_id' => $user->id,
                    'product_id' => $p->id,
                    'total' => $p->price,
                    'vote_reward' => $p->vote_reward,
                    'payment_method' => $methods[mt_rand(0, 2)],
                    'status' => 'paid',
                    'paid_at' => $at,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
                $credits[] = $this->credit($user, $order, $p->type, $p->name, $p->vote_reward, $at);
                $got += $p->vote_reward;
            }

            $toConsume = $spent[$user->id] ?? 0;
            foreach (collect($credits)->sortBy('expires_at') as $credit) {
                $take = min($toConsume, $credit->remaining);
                if ($take > 0) {
                    $credit->forceFill(['remaining' => $credit->remaining - $take])->saveQuietly();
                    $toConsume -= $take;
                }
            }

            if ($user->is($raka)) {
                // 3 suara yang akan kedaluwarsa 5 hari lagi, untuk demo pengingat.
                $this->credit($user, null, 'bonus', 'Bonus check-in', 3, now()->subDays(VoteCredit::VALID_DAYS - 5));
            }
        }
    }

    private function credit(User $user, ?Order $order, string $source, string $label, int $amount, $at): VoteCredit
    {
        return VoteCredit::create([
            'user_id' => $user->id,
            'order_id' => $order?->id,
            'source' => $source,
            'label' => $label,
            'amount' => $amount,
            'remaining' => $amount,
            'expires_at' => $at->copy()->addDays(VoteCredit::VALID_DAYS),
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function weighted(array $weights): int
    {
        $r = mt_rand(1, array_sum($weights));
        foreach ($weights as $i => $w) {
            if (($r -= $w) <= 0) {
                return $i;
            }
        }

        return 0;
    }
}
