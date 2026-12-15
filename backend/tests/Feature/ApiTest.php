<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vote;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $msisdn): array
    {
        $otp = $this->postJson('/api/auth/otp', ['msisdn' => $msisdn])->assertOk()->json();

        return $this->postJson('/api/auth/verify', ['msisdn' => $otp['msisdn'], 'code' => $otp['demo_otp']])->assertOk()->json();
    }

    private function staff(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role])->save();

        return $u;
    }

    public function test_invalid_number_is_rejected(): void
    {
        $this->postJson('/api/auth/otp', ['msisdn' => '1234'])->assertStatus(422)->assertJsonValidationErrors('msisdn');
    }

    public function test_otp_login_issues_token_and_welcome_votes_once(): void
    {
        $first = $this->login('0851 2345 6789');
        $this->assertNotEmpty($first['token']);
        $this->assertNotNull($first['toast']);

        $this->withToken($first['token'])->getJson('/api/me')->assertOk()->assertJsonPath('user.name', 'Pendukung 6789');
        $this->assertNull($this->login('085123456789')['toast']);
        $this->assertSame(2, User::where('msisdn', '6285123456789')->first()->voteBalance());
    }

    public function test_wrong_code_is_rejected(): void
    {
        $otp = $this->postJson('/api/auth/otp', ['msisdn' => '081234567890'])->json();
        $wrong = $otp['demo_otp'] === '000000' ? '111111' : '000000';
        $this->postJson('/api/auth/verify', ['msisdn' => $otp['msisdn'], 'code' => $wrong])
            ->assertStatus(422)->assertJsonValidationErrors('code');
    }

    public function test_public_endpoints_work_for_guests(): void
    {
        $event = $this->makeEvent();
        $this->seed(ProductSeeder::class);

        $this->getJson('/api/home')->assertOk();
        $this->getJson('/api/events')->assertOk()->assertJsonPath('data.0.slug', $event->slug);
        $this->getJson("/api/events/{$event->slug}")->assertOk()->assertJsonCount(2, 'candidates');
        $this->getJson('/api/shop')->assertOk();
        $this->getJson('/api/wallet')->assertUnauthorized();
    }

    public function test_vote_deducts_balance_and_rejects_insufficient(): void
    {
        $user = User::factory()->create();
        $this->giveVotes($user, 5);
        $c = $this->makeEvent()->candidates()->first();
        Sanctum::actingAs($user);

        $this->postJson("/api/vote/{$c->id}", ['amount' => 3])->assertOk()->assertJsonPath('balance', 2);
        $this->postJson("/api/vote/{$c->id}", ['amount' => 3])->assertStatus(422)->assertJsonPath('reason', 'insufficient');
        $this->assertSame(3, (int) $c->fresh()->votes_count);
        $this->assertSame(1, Vote::count());
    }

    public function test_closed_event_rejects_votes(): void
    {
        $user = User::factory()->create();
        $this->giveVotes($user, 5);
        $c = $this->makeEvent('closed')->candidates()->first();
        Sanctum::actingAs($user);

        $this->postJson("/api/vote/{$c->id}", ['amount' => 1])->assertStatus(422);
        $this->assertSame(5, $user->voteBalance());
    }

    public function test_checkout_creates_paid_order_and_credits_wallet(): void
    {
        $this->seed(ProductSeeder::class);
        $user = User::factory()->create();
        $product = Product::where('slug', 'paket-25gb')->first();
        Sanctum::actingAs($user);

        $res = $this->postJson("/api/checkout/{$product->slug}", ['payment_method' => 'ewallet'])->assertCreated();
        $order = Order::first();
        $this->assertTrue($order->isPaid());
        $res->assertJsonPath('balance', $order->vote_reward);
        $this->getJson("/api/orders/{$order->code}")->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/orders/{$order->code}")->assertNotFound();
    }

    public function test_roles_are_separated(): void
    {
        $user = User::factory()->create();
        $admin = $this->staff(User::ROLE_ADMIN);
        $panitia = $this->staff(User::ROLE_PANITIA);

        Sanctum::actingAs($user);
        $this->getJson('/api/admin/summary')->assertForbidden();
        $this->getJson('/api/panitia')->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/summary')->assertOk();
        $this->getJson('/api/panitia')->assertForbidden();
        $this->getJson('/api/wallet')->assertForbidden();

        Sanctum::actingAs($panitia);
        $this->getJson('/api/panitia')->assertOk();
        $this->getJson('/api/admin/summary')->assertForbidden();
    }

    public function test_blocking_a_user_revokes_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('web');

        Sanctum::actingAs($this->staff(User::ROLE_ADMIN));
        $this->patchJson("/api/admin/users/{$user->id}/toggle-block")->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_account_update(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $this->putJson('/api/account', ['name' => 'Nama Baru'])->assertOk();
        $this->assertSame('Nama Baru', $user->fresh()->name);
    }
}
