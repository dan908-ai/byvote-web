<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\User;
use App\Models\Vote;
use App\Services\VoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VotingTest extends TestCase
{
    use RefreshDatabase;

    private function candidate(string $state = 'open'): Candidate
    {
        return $this->makeEvent($state)->candidates()->first();
    }

    public function test_guest_cannot_vote(): void
    {
        $c = $this->candidate();
        $this->post("/vote/{$c->id}", ['amount' => 1])->assertRedirect('/masuk');
        $this->assertSame(0, Vote::count());
    }

    public function test_vote_deducts_balance_fifo_and_updates_total_atomically(): void
    {
        $user = User::factory()->create();
        $late = $this->giveVotes($user, 10, 60);
        $soon = $this->giveVotes($user, 3, 5);
        $c = $this->candidate();

        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 5, 'message' => 'Semangat!'])
            ->assertRedirect()->assertSessionHas('toast');

        $this->assertSame(0, $soon->fresh()->remaining, 'suara yang paling cepat kedaluwarsa dipakai dulu');
        $this->assertSame(8, $late->fresh()->remaining);
        $this->assertSame(8, $user->voteBalance());
        $this->assertSame(5, (int) $c->fresh()->votes_count);
        $this->assertDatabaseHas('votes', ['user_id' => $user->id, 'candidate_id' => $c->id, 'amount' => 5, 'message' => 'Semangat!']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vote.cast', 'user_id' => $user->id]);
    }

    public function test_insufficient_balance_is_rejected_without_side_effects(): void
    {
        $user = User::factory()->create();
        $this->giveVotes($user, 2);
        $c = $this->candidate();

        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 3])
            ->assertSessionHas('vote_error_reason', 'insufficient');

        $this->assertSame(2, $user->voteBalance());
        $this->assertSame(0, (int) $c->fresh()->votes_count);
    }

    public function test_expired_credits_cannot_be_used(): void
    {
        $user = User::factory()->create();
        $credit = $this->giveVotes($user, 10);
        $credit->forceFill(['expires_at' => now()->subMinute()])->save();
        $c = $this->candidate();

        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 1])->assertSessionHas('vote_error_reason', 'insufficient');
    }

    public function test_cannot_vote_on_closed_or_upcoming_event(): void
    {
        $user = User::factory()->create();
        $this->giveVotes($user, 10);

        foreach (['closed', 'soon'] as $state) {
            $c = $this->candidate($state);
            $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 1])->assertSessionHas('vote_error_reason', 'closed');
        }
        $this->assertSame(10, $user->voteBalance());
    }

    public function test_daily_limit_per_category(): void
    {
        $user = User::factory()->create();
        $this->giveVotes($user, 600);
        $c = $this->candidate();

        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => VoteService::DAILY_LIMIT])->assertSessionHas('toast');
        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 1])->assertSessionHas('vote_error_reason', 'daily_limit');

        $this->travel(1)->days();
        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 1])->assertSessionHas('toast');
    }

    public function test_input_validation(): void
    {
        $user = User::factory()->create();
        $this->giveVotes($user, 10);
        $c = $this->candidate();

        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 0])->assertSessionHasErrors('amount');
        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => -5])->assertSessionHasErrors('amount');
        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 'abc'])->assertSessionHasErrors('amount');
        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 1, 'message' => str_repeat('a', 101)])->assertSessionHasErrors('message');
        $this->assertSame(10, $user->voteBalance());
    }

    public function test_message_is_filtered_and_escaped_on_output(): void
    {
        $user = User::factory()->create();
        $this->giveVotes($user, 10);
        $c = $this->candidate();

        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 1, 'message' => 'dasar goblok <script>alert(1)</script>']);
        $vote = Vote::first();
        $this->assertStringContainsString('g*****', $vote->message);

        $html = $this->get('/event/'.$c->category->event->slug)->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_anonymous_vote_hides_name_in_feed(): void
    {
        $user = User::factory()->create(['name' => 'Nama Rahasia']);
        $this->giveVotes($user, 10);
        $c = $this->candidate();

        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 2, 'anonymous' => '1']);
        $this->get('/event/'.$c->category->event->slug)->assertSee('Pendukung rahasia');
        $this->get('/event/'.$c->category->event->slug)->assertDontSee('Nama Rahasia mendukung');
    }

    public function test_blocked_user_cannot_vote(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_blocked' => true])->save();
        $this->giveVotes($user, 10);
        $c = $this->candidate();

        $this->actingAs($user)->post("/vote/{$c->id}", ['amount' => 1])->assertSessionHas('vote_error_reason', 'blocked');
    }

    public function test_json_vote_response(): void
    {
        $user = User::factory()->create();
        $this->giveVotes($user, 4);
        $c = $this->candidate();

        $this->actingAs($user)->postJson("/vote/{$c->id}", ['amount' => 4])->assertOk()->assertJson(['balance' => 0]);
        $this->actingAs($user)->postJson("/vote/{$c->id}", ['amount' => 1])->assertStatus(422)->assertJson(['reason' => 'insufficient']);
    }

    public function test_csrf_is_enforced_on_vote(): void
    {
        $user = User::factory()->create();
        $c = $this->candidate();

        // Middleware CSRF aktif di luar unit test; pastikan route vote termasuk grup web.
        $route = app('router')->getRoutes()->getByName('vote.store');
        $this->assertContains('web', $route->gatherMiddleware());
        $this->assertContains('auth', $route->gatherMiddleware());
    }
}
