<?php

namespace Tests\Feature;

use App\Models\Event;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_render(): void
    {
        $event = Event::where('slug', 'pemilihan-duta-kampus-2026')->first();
        $candidate = $event->candidates()->first();

        foreach ([
            '/', '/event', '/event?status=buka', '/event?status=segera', '/event?status=selesai', '/event?q=duta',
            "/event/{$event->slug}", "/event/{$event->slug}?tab=info", "/event/{$event->slug}?tab=klasemen",
            "/event/{$event->slug}/kandidat/{$candidate->id}", '/toko', '/toko?tab=kartu', '/toko?tab=ballot',
            '/bantuan', '/masuk', '/up',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_home_shows_core_content(): void
    {
        $this->get('/')
            ->assertSee('Dukung')
            ->assertSee('Arena yang lagi')
            ->assertSee('Pemilihan Duta Kampus 2026')
            ->assertSee('Rp 2.000');
    }

    public function test_event_filters_by_status(): void
    {
        $this->get('/event?status=selesai')->assertSee('Apresiasi Pedagang Pasar Favorit')->assertDontSee('Festival Band Pelajar');
        $this->get('/event?status=segera')->assertSee('Festival Band Pelajar')->assertDontSee('Lomba Paskibra');
    }

    public function test_candidate_from_other_event_is_404(): void
    {
        $a = Event::where('slug', 'pemilihan-duta-kampus-2026')->first();
        $b = Event::where('slug', 'lomba-paskibra-antar-sma')->first();

        $this->get("/event/{$a->slug}/kandidat/{$b->candidates()->first()->id}")->assertNotFound();
    }

    public function test_unknown_page_is_friendly_404(): void
    {
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_live_endpoint_returns_json(): void
    {
        $event = Event::where('slug', 'pemilihan-duta-kampus-2026')->first();
        $cat = $event->categories()->first();

        $this->getJson("/event/{$event->slug}/live?kategori={$cat->id}")
            ->assertOk()
            ->assertJsonStructure(['total', 'candidates' => [['id', 'votes', 'pct']], 'feed']);
    }

    public function test_phone_numbers_never_rendered_publicly(): void
    {
        $event = Event::where('slug', 'pemilihan-duta-kampus-2026')->first();
        $this->get("/event/{$event->slug}")->assertDontSee('62813000000');
        $this->get('/')->assertDontSee('6281234560001');
    }

    public function test_security_headers_present(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By-Laravel');

        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
    }
}
