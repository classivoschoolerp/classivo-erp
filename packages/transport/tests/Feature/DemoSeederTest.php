<?php

namespace Classivo\Transport\Tests\Feature;

use Classivo\Transport\Database\Seeders\TransportDemoSeeder;
use Classivo\Transport\Models\RouteStoppage;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Tests\TestCase;

class DemoSeederTest extends TestCase
{
    public function test_seeder_is_idempotent(): void
    {
        $this->foundation();

        $this->seed(TransportDemoSeeder::class);
        $this->seed(TransportDemoSeeder::class);

        $this->assertSame(1, Vehicle::count());
        $this->assertSame(3, RouteStoppage::count());
    }
}
