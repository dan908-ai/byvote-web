<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\VoteCredit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /** Suara minimal dari setiap pembelian (PRD 1.5 #1). */
    public const MIN_REWARD = 2;

    /**
     * Checkout simulasi: pembayaran langsung dianggap berhasil, lalu suara masuk Dompet Suara.
     * Integrasi pembayaran asli berada di luar cakupan prototipe.
     */
    public function checkout(User $user, Product $product, string $paymentMethod): Order
    {
        if (! $product->is_active) {
            throw new VoteException('Produk ini sedang tidak tersedia.');
        }

        if (! array_key_exists($paymentMethod, Order::PAYMENT_METHODS)) {
            throw new VoteException('Metode pembayaran tidak dikenal.');
        }

        return DB::transaction(function () use ($user, $product, $paymentMethod) {
            $reward = max(self::MIN_REWARD, (int) $product->vote_reward);

            $order = Order::create([
                'code' => (string) Str::ulid(),
                'user_id' => $user->id,
                'product_id' => $product->id,
                'total' => $product->price,
                'vote_reward' => $reward,
                'payment_method' => $paymentMethod,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            VoteCredit::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'source' => $product->type,
                'label' => $product->name,
                'amount' => $reward,
                'remaining' => $reward,
                'expires_at' => now()->addDays(VoteCredit::VALID_DAYS),
            ]);

            AuditLog::record('order.paid', [
                'order' => $order->code,
                'product' => $product->slug,
                'votes' => $reward,
            ], $user->id);

            return $order;
        });
    }

    /** +2 suara sambutan untuk akun baru, hanya sekali per nomor (PRD 3.4 #9). */
    public function grantWelcomeBonus(User $user): bool
    {
        return DB::transaction(function () use ($user) {
            $fresh = User::whereKey($user->id)->lockForUpdate()->first();
            if ($fresh->welcome_bonus_claimed) {
                return false;
            }

            VoteCredit::create([
                'user_id' => $user->id,
                'source' => 'bonus',
                'label' => 'Suara sambutan',
                'amount' => self::MIN_REWARD,
                'remaining' => self::MIN_REWARD,
                'expires_at' => now()->addDays(VoteCredit::VALID_DAYS),
            ]);

            $fresh->forceFill(['welcome_bonus_claimed' => true])->save();
            $user->welcome_bonus_claimed = true;

            AuditLog::record('bonus.welcome', ['votes' => self::MIN_REWARD], $user->id);

            return true;
        });
    }
}
