<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_number_is_rejected(): void
    {
        $this->from('/masuk')->post('/masuk', ['msisdn' => '1234'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors('msisdn');
    }

    public function test_full_otp_login_creates_account_with_welcome_votes(): void
    {
        $this->post('/masuk', ['msisdn' => '0851 2345 6789'])->assertRedirect('/masuk/verifikasi');
        $code = session('demo_otp');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $this->get('/masuk/verifikasi')->assertOk()->assertSee('+62 851 •••• 6789')->assertSee($code);

        $this->post('/masuk/verifikasi', ['code' => $code])->assertRedirect('/dompet');
        $this->assertAuthenticated();

        $user = User::where('msisdn', '6285123456789')->first();
        $this->assertSame(2, $user->voteBalance());
        $this->assertTrue($user->welcome_bonus_claimed);
    }

    public function test_welcome_bonus_only_once_per_number(): void
    {
        foreach ([1, 2] as $_) {
            $this->post('/masuk', ['msisdn' => '081234567890']);
            $this->post('/masuk/verifikasi', ['code' => session('demo_otp')]);
            $this->post('/keluar');
        }

        $this->assertSame(2, User::where('msisdn', '6281234567890')->first()->voteBalance());
    }

    public function test_wrong_code_fails_and_locks_after_max_attempts(): void
    {
        $this->post('/masuk', ['msisdn' => '081234567890']);
        $code = session('demo_otp');
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk/verifikasi', ['code' => $wrong])->assertSessionHasErrors('code');
        }

        // Setelah 5 kali salah, kode benar pun ditolak.
        $this->post('/masuk/verifikasi', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_expired_code_is_rejected(): void
    {
        $this->post('/masuk', ['msisdn' => '081234567890']);
        $code = session('demo_otp');
        $this->travel(OtpService::TTL_MINUTES + 1)->minutes();

        $this->post('/masuk/verifikasi', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_resend_after_expiry_accepts_only_the_new_code(): void
    {
        $this->post('/masuk', ['msisdn' => '081234567890']);
        $old = session('demo_otp');
        $this->travel(OtpService::TTL_MINUTES + 1)->minutes();
        $this->post('/masuk/verifikasi', ['code' => $old])->assertSessionHasErrors('code');

        $this->post('/masuk', ['msisdn' => '081234567890'])->assertRedirect(route('login.verify'));
        $new = session('demo_otp');
        if ($new !== $old) {
            $this->post('/masuk/verifikasi', ['code' => $old])->assertSessionHasErrors('code');
        }
        $this->post('/masuk/verifikasi', ['code' => $new])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_otp_send_is_rate_limited(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post('/masuk', ['msisdn' => '081234567890'])->assertRedirect();
        }
        $this->post('/masuk', ['msisdn' => '081234567890'])->assertStatus(429);
    }

    public function test_return_path_after_login_blocks_open_redirect(): void
    {
        $this->get('/masuk?ke=//evil.example.com');
        $this->assertNull(session('url.intended'));

        $this->get('/masuk?ke=/\\evil.example.com');
        $this->assertNull(session('url.intended'));

        $this->get('/masuk?ke=/event/abc');
        $this->assertSame(url('/event/abc'), session('url.intended'));
    }

    public function test_blocked_account_cannot_login(): void
    {
        $user = User::factory()->create(['msisdn' => '6281234567890']);
        $user->forceFill(['is_blocked' => true])->save();

        $this->post('/masuk', ['msisdn' => '081234567890']);
        $this->post('/masuk/verifikasi', ['code' => session('demo_otp')])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_protected_pages_redirect_guests(): void
    {
        foreach (['/dompet', '/akun', '/checkout/ballot-fan', '/panitia', '/admin'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
    }

    public function test_existing_user_can_log_in_again(): void
    {
        User::factory()->create(['msisdn' => '6281234567891']);

        $this->post('/masuk', ['msisdn' => '081234567891']);
        $this->post('/masuk/verifikasi', ['code' => session('demo_otp')])->assertRedirect('/dompet');
        $this->assertAuthenticated();
    }
}
