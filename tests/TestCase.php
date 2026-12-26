<?php

namespace Tests;

use App\Models\Ranking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
    }

    /** Fija la hora, expresada en la zona de Madrid salvo que se indique otra. */
    protected function at(string $time, string $timezone = 'Europe/Madrid'): void
    {
        $this->travelTo(CarbonImmutable::parse($time, $timezone));
    }

    /** @return list<array<string, mixed>> */
    protected function fiveSongs(): array
    {
        return array_map(fn (int $i) => ['title' => "Canción $i", 'artist' => "Artista $i", 'review' => "Reseña $i"], range(1, 5));
    }

    protected function ranking(User $user, int $year = 2026, int $month = 0): Ranking
    {
        $ranking = $user->rankings()->create(['year' => $year, 'month' => $month]);
        $ranking->replaceSongs($this->fiveSongs());

        return $ranking->refresh();
    }
}
