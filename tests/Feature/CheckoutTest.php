<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    public function test_every_product_gives_at_least_two_votes(): void
    {
        $this->assertSame(0, Product::where('vote_reward', '<', 2)->count());
    }

    public function test_checkout_creates_paid_order_and_credits_wallet(): void
    {
        $user = User::factory()->create();
        $product = Product::where('slug', 'paket-25gb')->first();

        $this->actingAs($user)->get("/checkout/{$product->slug}")->assertOk()->assertSee('Rp 50.000');

        $res = $this->actingAs($user)->post("/checkout/{$product->slug}", ['payment_method' => 'ewallet']);
        $order = Order::first();
        $res->assertRedirect(route('orders.show', $order));

        $this->assertTrue($order->isPaid());
        $this->assertSame(5, $order->vote_reward);
        $this->assertSame(5, $user->voteBalance());
        $this->assertTrue($order->credit->expires_at->between(now()->addDays(89), now()->addDays(91)));

        $this->actingAs($user)->get(route('orders.show', $order))->assertOk()->assertSee('+5 suara');
    }

    public function test_invalid_payment_method_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/checkout/ballot-fan', ['payment_method' => 'bitcoin'])->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::count());
    }

    public function test_inactive_product_not_purchasable(): void
    {
        $user = User::factory()->create();
        Product::where('slug', 'ballot-fan')->update(['is_active' => false]);
        $this->actingAs($user)->get('/checkout/ballot-fan')->assertNotFound();
    }

    public function test_order_page_is_private_to_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post('/checkout/ballot-fan', ['payment_method' => 'va']);
        $order = Order::first();

        $this->actingAs($other)->get(route('orders.show', $order))->assertNotFound();
    }

    public function test_return_flow_back_to_candidate_after_checkout(): void
    {
        $user = User::factory()->create();
        $candidate = $this->makeEvent()->candidates()->first();

        $this->actingAs($user)->get("/checkout/ballot-fan?kembali={$candidate->id}")->assertSee($candidate->name);
        $res = $this->actingAs($user)->post('/checkout/ballot-fan', ['payment_method' => 'pulsa', 'kembali' => $candidate->id]);
        $this->actingAs($user)->get($res->headers->get('Location'))->assertSee('Lanjut vote '.$candidate->name)->assertSee('vote='.$candidate->id, false);
    }
}
