<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_and_account_render_for_user(): void
    {
        $user = User::factory()->create(['msisdn' => '6281234560009']);
        $this->giveVotes($user, 7);
        $this->giveVotes($user, 3, 3);

        $this->actingAs($user)->get('/dompet')->assertOk()->assertSee('10')->assertSee('3 suara berakhir dalam 7 hari');
        $this->actingAs($user)->get('/dompet?filter=keluar')->assertOk();
        $this->actingAs($user)->get('/akun')->assertOk()->assertSee('0812••••0009')->assertDontSee('6281234560009');
    }

    public function test_update_profile_and_privacy(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/akun', ['name' => 'Raka P.', 'hide_name' => '1'])->assertSessionHas('toast');
        $this->assertSame('Raka P.', $user->fresh()->name);
        $this->assertTrue($user->fresh()->hide_name);

        $this->actingAs($user)->put('/akun', ['name' => '<b>x</b>'])->assertSessionHasErrors('name');
    }

    public function test_role_cannot_be_escalated_via_mass_assignment(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/akun', ['name' => 'Coba', 'role' => 'admin', 'is_blocked' => 0]);
        $this->assertSame('user', $user->fresh()->role);
    }
}
