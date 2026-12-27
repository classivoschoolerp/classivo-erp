<?php

namespace Classivo\Hostel;

use Classivo\Hostel\Filament\Pages\HostelOccupancy;
use Classivo\Hostel\Filament\Resources\HostelAllocations\HostelAllocationResource;
use Classivo\Hostel\Filament\Resources\HostelRooms\HostelRoomResource;
use Classivo\Hostel\Filament\Resources\Hostels\HostelResource;
use Classivo\Hostel\Filament\Resources\RoomTypes\RoomTypeResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Registers the hostel resources on a Filament panel:
 *
 *     ->plugin(\Classivo\Hostel\HostelPlugin::make())
 */
class HostelPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-hostel';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            HostelResource::class,
            RoomTypeResource::class,
            HostelRoomResource::class,
            HostelAllocationResource::class,
        ])->pages([
            HostelOccupancy::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
