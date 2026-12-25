<?php

namespace Classivo\Transport\Tests\Feature;

use Classivo\Students\Models\Guardian;
use Classivo\Transport\Contracts\GpsProvider;
use Classivo\Transport\Database\Seeders\TransportDemoSeeder;
use Classivo\Transport\Filament\Pages\LiveMap;
use Classivo\Transport\Filament\Pages\WhereIsMyBus;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\RouteStoppage;
use Classivo\Transport\Models\Stoppage;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Models\VehiclePosition;
use Classivo\Transport\Services\SimulatedGpsProvider;
use Classivo\Transport\Services\TransportAssignmentService;
use Classivo\Transport\Support\GpsPosition;
use Classivo\Transport\Support\TransportPermissions as P;
use Classivo\Transport\Tests\Support\StudentFixture;
use Classivo\Transport\Tests\TestCase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

class GpsTrackingTest extends TestCase
{
    private function vehicleWithToken(): array
    {
        $this->foundation();
        $vehicle = Vehicle::create(['vehicle_number' => 'GPS-1', 'capacity' => 20, 'status' => true]);

        return [$vehicle, $vehicle->issueGpsToken()];
    }

    public function test_only_the_hash_of_the_token_is_stored_and_reissue_revokes_the_old_one(): void
    {
        [$vehicle, $token] = $this->vehicleWithToken();

        $this->assertNotSame($token, $vehicle->fresh()->gps_token_hash);
        $this->assertSame($vehicle->id, Vehicle::findByGpsToken($token)->id);

        $new = $vehicle->issueGpsToken();
        $this->assertNull(Vehicle::findByGpsToken($token));
        $this->assertNotNull(Vehicle::findByGpsToken($new));
    }

    public function test_ingest_stores_a_position_for_the_tokens_vehicle(): void
    {
        [$vehicle, $token] = $this->vehicleWithToken();

        $this->postJson('/api/transport/gps', ['lat' => 12.5, 'lng' => 77.25, 'speed_kmph' => 30], ['Authorization' => 'Bearer '.$token])
            ->assertCreated()->assertJson(['stored' => 1]);

        $row = VehiclePosition::withoutGlobalScopes()->first();
        $this->assertSame($vehicle->id, $row->vehicle_id);
        $this->assertSame($vehicle->school_id, $row->school_id);
        $this->assertEquals(12.5, $row->latitude);
    }

    public function test_ingest_accepts_the_device_token_header_and_batches(): void
    {
        [, $token] = $this->vehicleWithToken();

        $this->postJson('/api/transport/gps', ['positions' => [
            ['lat' => 1, 'lng' => 2, 'recorded_at' => now()->subMinutes(2)->toIso8601String()],
            ['lat' => 1.1, 'lng' => 2.1],
        ]], ['X-Device-Token' => $token])->assertCreated()->assertJson(['stored' => 2]);
    }

    public function test_ingest_rejects_missing_wrong_and_revoked_tokens_and_bad_data(): void
    {
        [$vehicle, $token] = $this->vehicleWithToken();

        $this->postJson('/api/transport/gps', ['lat' => 1, 'lng' => 2])->assertUnauthorized();
        $this->postJson('/api/transport/gps', ['lat' => 1, 'lng' => 2], ['Authorization' => 'Bearer nope'])->assertUnauthorized();
        $this->postJson('/api/transport/gps', ['lat' => 91, 'lng' => 2], ['Authorization' => 'Bearer '.$token])->assertStatus(422);
        $this->postJson('/api/transport/gps', ['positions' => array_fill(0, 51, ['lat' => 1, 'lng' => 2])], ['Authorization' => 'Bearer '.$token])->assertStatus(422);

        $vehicle->revokeGpsToken();
        $this->postJson('/api/transport/gps', ['lat' => 1, 'lng' => 2], ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        $this->assertSame(0, VehiclePosition::withoutGlobalScopes()->count());
    }

    public function test_future_device_clock_is_clamped_to_now(): void
    {
        [, $token] = $this->vehicleWithToken();

        $this->postJson('/api/transport/gps', ['lat' => 1, 'lng' => 2, 'recorded_at' => now()->addDay()->toIso8601String()], ['Authorization' => 'Bearer '.$token])->assertCreated();

        $this->assertFalse(VehiclePosition::withoutGlobalScopes()->first()->recorded_at->isFuture());
    }

    public function test_ingest_is_throttled(): void
    {
        [, $token] = $this->vehicleWithToken();
        config(['transport.gps.throttle_per_minute' => 2]);

        $headers = ['Authorization' => 'Bearer '.$token];
        $this->postJson('/api/transport/gps', ['lat' => 1, 'lng' => 2], $headers)->assertCreated();
        $this->postJson('/api/transport/gps', ['lat' => 1, 'lng' => 2], $headers)->assertCreated();
        $this->postJson('/api/transport/gps', ['lat' => 1, 'lng' => 2], $headers)->assertStatus(429);
    }

    public function test_provider_returns_latest_fix_and_last_seen_status(): void
    {
        [$vehicle] = $this->vehicleWithToken();
        $gps = app(GpsProvider::class);

        $this->assertNull($gps->latest($vehicle));

        foreach ([[now()->subHours(3), 1.0], [now()->subSeconds(30), 2.0]] as [$at, $lat]) {
            VehiclePosition::create(['vehicle_id' => $vehicle->id, 'latitude' => $lat, 'longitude' => 3, 'recorded_at' => $at]);
        }

        $position = $gps->latest($vehicle);
        $this->assertEquals(2.0, $position->latitude);
        $this->assertSame(GpsPosition::ONLINE, $position->status());
        $this->assertSame(GpsPosition::STALE, (new GpsPosition(1, 1, now()->subMinutes(10)))->status());
        $this->assertSame(GpsPosition::OFFLINE, (new GpsPosition(1, 1, now()->subHours(2)))->status());
    }

    public function test_simulated_provider_follows_the_route_stops(): void
    {
        $this->foundation();
        $this->seed(TransportDemoSeeder::class);

        $position = app(SimulatedGpsProvider::class)->latest(Vehicle::first());

        $this->assertTrue($position->simulated);
        $this->assertEqualsWithDelta(40.73, $position->latitude, 0.1);
    }

    public function test_prune_command_deletes_old_positions(): void
    {
        [$vehicle] = $this->vehicleWithToken();
        VehiclePosition::create(['vehicle_id' => $vehicle->id, 'latitude' => 1, 'longitude' => 1, 'recorded_at' => now()->subDays(40)]);
        VehiclePosition::create(['vehicle_id' => $vehicle->id, 'latitude' => 1, 'longitude' => 1, 'recorded_at' => now()]);

        $this->artisan('transport:prune-positions')->assertSuccessful();

        $this->assertSame(1, VehiclePosition::withoutGlobalScopes()->count());
    }

    public function test_live_map_is_deny_by_default_and_renders_vehicle_status(): void
    {
        [$vehicle] = $this->vehicleWithToken();
        VehiclePosition::create(['vehicle_id' => $vehicle->id, 'latitude' => 10, 'longitude' => 20, 'recorded_at' => now()]);

        $this->signIn([]);
        $this->assertFalse(LiveMap::canAccess());
        Livewire::test(LiveMap::class)->assertForbidden();

        $this->signIn([P::LIVE_MAP]);
        Livewire::test(LiveMap::class)->assertOk()->assertSee('GPS-1')->assertSee('Online')
            ->call('refresh')->assertDispatched('transport-positions');

        app()->setLocale('hi');
        Livewire::test(LiveMap::class)->assertSee(__('transport::transport.gps.statuses.online'));
    }

    public function test_where_is_my_bus_shows_only_the_childs_bus_and_route(): void
    {
        [$school, $branch] = $this->foundation();
        if (! Schema::hasTable('guardians')) {
            $this->markTestSkipped('students package migrations (guardians) not available.');
        }

        $route = Route::create(['title' => 'Mine', 'status' => true]);
        $other = Route::create(['title' => 'Other Route', 'status' => true]);
        $stop = Stoppage::create(['name' => 'Home Stop', 'latitude' => 10, 'longitude' => 20, 'status' => true]);
        RouteStoppage::create(['route_id' => $route->id, 'stoppage_id' => $stop->id, 'fare' => 10, 'sequence' => 1]);
        $mine = Vehicle::create(['vehicle_number' => 'BUS-MINE', 'status' => true]);
        $theirs = Vehicle::create(['vehicle_number' => 'BUS-OTHER', 'status' => true]);
        VehiclePosition::create(['vehicle_id' => $mine->id, 'latitude' => 10, 'longitude' => 20, 'recorded_at' => now()]);
        VehiclePosition::create(['vehicle_id' => $theirs->id, 'latitude' => 50, 'longitude' => 60, 'recorded_at' => now()]);

        $child = StudentFixture::make($school->id, $branch->id, 'P-1', 'Mine');
        $stranger = StudentFixture::make($school->id, $branch->id, 'P-2', 'Stranger');
        app(TransportAssignmentService::class)->assign($child, ['route_id' => $route->id, 'stoppage_id' => $stop->id, 'vehicle_id' => $mine->id]);
        app(TransportAssignmentService::class)->assign($stranger, ['route_id' => $other->id, 'vehicle_id' => $theirs->id]);

        $user = $this->signIn([P::WHERE_IS_MY_BUS]);
        $guardian = Guardian::create(['school_id' => $school->id, 'branch_id' => $branch->id, 'name' => 'Parent', 'user_id' => $user->id]);
        $guardian->students()->attach($child->id);

        $page = Livewire::test(WhereIsMyBus::class)->assertOk()
            ->assertSee('BUS-MINE')->assertSee('Home Stop')
            ->assertDontSee('BUS-OTHER')->assertDontSee('Other Route');

        // The browser cannot be tricked into following someone else's child.
        $page->set('studentId', $stranger->id)->assertForbidden();
    }

    public function test_where_is_my_bus_needs_the_permission_even_for_a_guardian(): void
    {
        $this->foundation();
        $this->signIn([]);

        $this->assertFalse(WhereIsMyBus::canAccess());
        Livewire::test(WhereIsMyBus::class)->assertForbidden();
    }
}
