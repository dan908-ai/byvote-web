<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_cannot_open_panitia_or_admin(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/panitia')->assertForbidden();
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_panitia_sees_only_own_events_and_can_export(): void
    {
        $panitia = User::factory()->panitia()->create();
        $mine = $this->makeEvent();
        $mine->update(['owner_id' => $panitia->id, 'name' => 'Event Milikku']);
        $other = $this->makeEvent();
        $other->update(['name' => 'Event Orang Lain']);

        $this->actingAs($panitia)->get('/panitia')->assertOk()->assertSee('Event Milikku')->assertDontSee('Event Orang Lain');
        $this->actingAs($panitia)->get("/panitia/event/{$mine->slug}/export")->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->actingAs($panitia)->get("/panitia/event/{$other->slug}/export")->assertForbidden();
    }

    public function test_csv_export_neutralises_formula_injection(): void
    {
        $panitia = User::factory()->panitia()->create();
        $event = $this->makeEvent();
        $event->update(['owner_id' => $panitia->id]);
        Candidate::first()->update(['name' => '=HYPERLINK("http://evil")']);

        $csv = $this->actingAs($panitia)->get("/panitia/event/{$event->slug}/export")->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_admin_can_moderate_message_and_block_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $c = $this->makeEvent()->candidates()->first();
        $vote = Vote::create(['user_id' => $user->id, 'candidate_id' => $c->id, 'category_id' => $c->category_id, 'amount' => 1, 'message' => 'Pesan buruk']);

        $this->actingAs($admin)->patch("/admin/vote/{$vote->id}/moderasi")->assertRedirect();
        $this->assertTrue($vote->fresh()->is_hidden);
        $this->get('/event/'.$c->category->event->slug)->assertDontSee('Pesan buruk');

        $this->actingAs($admin)->patch("/admin/user/{$user->id}/blokir")->assertRedirect();
        $this->assertTrue($user->fresh()->is_blocked);

        $this->actingAs($admin)->patch("/admin/user/{$admin->id}/blokir")->assertStatus(422);
    }

    public function test_admin_sections_render_and_conversion_can_be_updated(): void
    {
        $admin = User::factory()->admin()->create();
        $this->makeEvent();
        foreach (['ringkasan', 'konversi', 'moderasi', 'audit', 'akun', 'event'] as $s) {
            $this->actingAs($admin)->get("/admin/$s")->assertOk();
        }
        $this->actingAs($admin)->get('/admin/tidak-ada')->assertNotFound();

        $p = \App\Models\Product::create(['type' => 'ballot', 'slug' => 'uji', 'name' => 'Uji', 'price' => 2000, 'vote_reward' => 2]);
        $this->actingAs($admin)->put('/admin/konversi', ['products' => [$p->id => ['vote_reward' => 1, 'is_active' => 1]]])->assertSessionHasErrors();
        $this->actingAs($admin)->put('/admin/konversi', ['products' => [$p->id => ['vote_reward' => 4, 'is_active' => 0]]])->assertRedirect();
        $this->assertSame(4, $p->fresh()->vote_reward);
        $this->assertFalse($p->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'conversion.update']);
    }

    public function test_admin_can_create_edit_and_delete_products_and_events(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->panitia()->create();
        $this->actingAs($admin)->get('/admin/konversi/baru')->assertOk();
        $this->actingAs($admin)->get('/admin/event/baru')->assertOk();

        $this->actingAs($admin)->post('/admin/konversi/baru', ['type' => 'paket', 'name' => 'Paket Uji 10 GB', 'price' => 30000, 'vote_reward' => 1])->assertSessionHasErrors('vote_reward');
        $this->actingAs($admin)->post('/admin/konversi/baru', ['type' => 'paket', 'name' => 'Paket Uji 10 GB', 'price' => 30000, 'vote_reward' => 6, 'features' => "Satu\nDua", 'is_active' => 1])->assertRedirect();
        $p = \App\Models\Product::where('slug', 'paket-uji-10-gb')->firstOrFail();
        $this->assertSame(['Satu', 'Dua'], $p->features);
        $this->actingAs($admin)->get("/admin/konversi/{$p->slug}/ubah")->assertOk()->assertSee('Paket Uji 10 GB');
        $this->actingAs($admin)->put("/admin/konversi/{$p->slug}/ubah", ['type' => 'paket', 'name' => 'Paket Uji 12 GB', 'price' => 35000, 'vote_reward' => 8])->assertRedirect();
        $this->assertSame(8, $p->fresh()->vote_reward);
        $this->actingAs($admin)->delete("/admin/konversi/{$p->slug}")->assertRedirect();
        $this->assertModelMissing($p);

        $data = ['name' => 'Lomba Uji', 'organizer' => 'OSIS', 'location' => 'Jakarta', 'description' => 'Deskripsi', 'theme' => 'pink', 'owner_id' => $owner->id, 'start_at' => now()->toDateTimeString(), 'end_at' => now()->subDay()->toDateTimeString()];
        $this->actingAs($admin)->post('/admin/event/baru', $data)->assertSessionHasErrors('end_at');
        $this->actingAs($admin)->post('/admin/event/baru', ['end_at' => now()->addWeek()->toDateTimeString()] + $data)->assertRedirect();
        $e = \App\Models\Event::where('slug', 'lomba-uji')->firstOrFail();
        $this->assertSame($owner->id, $e->owner_id);
        $this->assertFalse($e->is_published);
        $this->actingAs($admin)->put("/admin/event/{$e->slug}/ubah", ['name' => 'Lomba Uji Baru', 'is_published' => 1, 'end_at' => now()->addWeek()->toDateTimeString()] + $data)->assertRedirect();
        $this->assertTrue($e->fresh()->is_published);
        $this->actingAs($admin)->delete("/admin/event/{$e->slug}")->assertRedirect();
        $this->assertModelMissing($e);
        $this->assertDatabaseHas('audit_logs', ['action' => 'event.delete']);

        $this->actingAs($owner)->get('/admin/event/baru')->assertRedirect();
    }

    public function test_roles_stay_in_their_own_area(): void
    {
        $admin = User::factory()->admin()->create();
        $panitia = User::factory()->panitia()->create();

        foreach (['/', '/toko', '/dompet', '/event', '/panitia'] as $url) {
            $this->actingAs($admin)->get($url)->assertRedirect(route('admin.index'));
        }
        foreach (['/', '/toko', '/dompet', '/admin'] as $url) {
            $this->actingAs($panitia)->get($url)->assertRedirect(route('panitia.index'));
        }
        \App\Models\Product::create(['type' => 'ballot', 'slug' => 'ballot-fan', 'name' => 'Ballot Fan', 'price' => 9000, 'vote_reward' => 10]);
        $this->actingAs($panitia)->post('/checkout/ballot-fan')->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('Dompet Suara');
    }

    public function test_panitia_cannot_moderate(): void
    {
        $panitia = User::factory()->panitia()->create();
        $user = User::factory()->create();
        $this->actingAs($panitia)->patch("/admin/user/{$user->id}/blokir")->assertForbidden();
    }
}
