<?php

namespace Classivo\Hostel\Filament\Pages;

use BackedEnum;
use Classivo\Hostel\Models\Hostel;
use Classivo\Hostel\Models\HostelRoom;
use Classivo\Hostel\Support\HostelPermissions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Hostel occupancy report: beds, occupied and free per hostel with an occupancy
 * percentage, and a room-by-room vacancy list that can be narrowed to one hostel.
 * Both reports are public methods so the tests and the view share one query path.
 */
class HostelOccupancy extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 50;

    protected string $view = 'classivo-hostel::pages.hostel-occupancy';

    public ?int $hostelId = null;

    public static function getNavigationGroup(): ?string
    {
        return __('classivo-hostel::hostel.nav_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('classivo-hostel::hostel.nav.occupancy');
    }

    public function getTitle(): string
    {
        return __('classivo-hostel::hostel.nav.occupancy');
    }

    public static function canAccess(): bool
    {
        return HostelPermissions::can(HostelPermissions::REPORTS_VIEW);
    }

    /** @return Collection<int, array{id:int,name:string,type:string,total:int,occupied:int,available:int,percent:int}> */
    public function hostels(): Collection
    {
        return Hostel::query()->orderBy('name')->get()->map(function (Hostel $h): array {
            $total = $h->totalBeds();
            $occupied = $h->occupiedBeds();

            return [
                'id' => $h->id,
                'name' => $h->name,
                'type' => $h->type,
                'total' => $total,
                'occupied' => $occupied,
                'available' => max(0, $total - $occupied),
                'percent' => $total > 0 ? (int) round($occupied / $total * 100) : 0,
            ];
        });
    }

    /** @return Collection<int, array{hostel:string,room_no:string,capacity:int,occupied:int,available:int}> */
    public function rooms(): Collection
    {
        return HostelRoom::query()
            ->with('hostel')
            ->when($this->hostelId, fn ($q, $id) => $q->where('hostel_id', $id))
            ->orderBy('hostel_id')->orderBy('room_no')->get()
            ->map(fn (HostelRoom $r): array => [
                'hostel' => (string) $r->hostel?->name,
                'room_no' => $r->room_no,
                'capacity' => (int) $r->capacity,
                'occupied' => $r->occupiedBeds(),
                'available' => $r->availableBeds(),
            ]);
    }

    /** @return array{total:int,occupied:int,available:int} */
    public function totals(): array
    {
        $h = $this->hostels();

        return [
            'total' => $h->sum('total'),
            'occupied' => $h->sum('occupied'),
            'available' => $h->sum('available'),
        ];
    }
}
