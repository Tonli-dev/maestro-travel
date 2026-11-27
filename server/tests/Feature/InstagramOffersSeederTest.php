<?php

namespace Tests\Feature;

use App\Models\Trip;
use Database\Seeders\InstagramOffersSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class InstagramOffersSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_import_is_repeatable_and_preserves_employee_edits(): void
    {
        $this->seed(InstagramOffersSeeder::class);
        $trip = Trip::where('slug', 'instagram-advent-zagreb-2026')->sole();
        $this->assertSame(4, $trip->departures()->count());
        $this->assertSame('69.00', $trip->departures()->first()->price);
        $trip->update(['title' => 'Izmijenjena ponuda']);
        $this->seed(InstagramOffersSeeder::class);
        $this->assertSame(8, Trip::count());
        $this->assertSame('Izmijenjena ponuda', $trip->fresh()->title);
        $this->assertSame(4, $trip->departures()->count());
        $this->assertNull(Trip::where('slug', 'instagram-bec-parndorf-sijecanj-2027')->sole()->departures()->first()->price);
    }
}
