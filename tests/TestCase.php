<?php

namespace Tests;

use App\Models\Candidate;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Models\VoteCredit;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function makeEvent(string $state = 'open'): Event
    {
        [$start, $end] = match ($state) {
            'soon' => [now()->addDay(), now()->addDays(5)],
            'closed' => [now()->subDays(5), now()->subDay()],
            default => [now()->subDay(), now()->addDays(5)],
        };

        $event = Event::create([
            'slug' => 'event-'.uniqid(),
            'name' => 'Event Uji',
            'organizer' => 'Panitia Uji',
            'location' => 'Bandung',
            'description' => 'Deskripsi',
            'rules' => "Aturan 1\nAturan 2",
            'start_at' => $start,
            'end_at' => $end,
        ]);

        $category = Category::create(['event_id' => $event->id, 'slug' => 'kategori', 'name' => 'Kategori Uji']);
        foreach ([1, 2] as $n) {
            Candidate::create(['category_id' => $category->id, 'number' => $n, 'name' => "Kandidat $n", 'origin' => 'Asal']);
        }

        return $event;
    }

    protected function giveVotes(User $user, int $amount, ?int $expiresInDays = 90): VoteCredit
    {
        return VoteCredit::create([
            'user_id' => $user->id,
            'source' => 'ballot',
            'label' => 'Uji',
            'amount' => $amount,
            'remaining' => $amount,
            'expires_at' => now()->addDays($expiresInDays),
        ]);
    }
}
