<?php

namespace Classivo\Transport\Tests\Unit;

use Classivo\Transport\Filament\Pages\TransportReports;
use Classivo\Transport\Filament\Resources\Drivers\DriverResource;
use Classivo\Transport\Filament\Resources\Routes\RouteResource;
use Classivo\Transport\Filament\Resources\Stoppages\StoppageResource;
use Classivo\Transport\Filament\Resources\Vehicles\VehicleResource;
use Classivo\Transport\Tests\TestCase;
use Classivo\Transport\TransportPlugin;
use Filament\Panel;

class ClassesLoadTest extends TestCase
{
    public function test_plugin_registers_resources_and_pages_on_a_panel(): void
    {
        $panel = Panel::make()->id('admin')->plugin(TransportPlugin::make());

        $this->assertCount(4, $panel->getResources());
        $this->assertContains(TransportReports::class, $panel->getPages());
    }

    public function test_navigation_is_translated(): void
    {
        $this->assertSame('Transport', RouteResource::getNavigationGroup());

        app()->setLocale('hi');
        $this->assertSame('मार्ग', RouteResource::getNavigationLabel());
    }

    public function test_every_resource_defines_pages(): void
    {
        foreach ([
            DriverResource::class,
            VehicleResource::class,
            RouteResource::class,
            StoppageResource::class,
        ] as $resource) {
            $this->assertNotEmpty($resource::getPages());
        }
    }
}
