<?php

namespace Classivo\Transport\Filament\Pages;

use BackedEnum;
use Classivo\Students\Models\Student;
use Classivo\Transport\Contracts\ResolvesGuardianChildren;
use Classivo\Transport\Filament\Concerns\HasTransportNavigation;
use Classivo\Transport\Services\ChildBusLocator;
use Classivo\Transport\Support\TransportPermissions;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Parent portal view: where is my child's bus. Shows ONLY the vehicle assigned to
 * the selected child and the stops of that child's route. Requires the
 * transport.where_is_my_bus permission AND that the child belongs to the signed-in
 * user according to ResolvesGuardianChildren.
 */
class WhereIsMyBus extends Page
{
    use HasTransportNavigation;

    protected static string $navKey = 'where_is_my_bus';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 1;

    protected string $view = 'transport::pages.where-is-my-bus';

    public ?int $studentId = null;

    public static function canAccess(): bool
    {
        return TransportPermissions::allows(TransportPermissions::WHERE_IS_MY_BUS);
    }

    public function getTitle(): string
    {
        return __('transport::transport.nav.where_is_my_bus');
    }

    public function mount(): void
    {
        $this->studentId = $this->allowedStudentIds()[0] ?? null;
    }

    public function updatedStudentId(): void
    {
        abort_unless($this->studentId !== null && in_array((int) $this->studentId, $this->allowedStudentIds(), true), 403);
    }

    /** @return list<int> */
    private function allowedStudentIds(): array
    {
        $user = auth()->user();

        return $user ? app(ResolvesGuardianChildren::class)->studentIdsFor($user) : [];
    }

    /** @return Collection<int, Student> */
    public function children(): Collection
    {
        $ids = $this->allowedStudentIds();

        return $ids === [] ? collect() : Student::query()->whereIn('id', $ids)->orderBy('first_name')->get();
    }

    /** @return array<string, mixed>|null */
    public function busInfo(): ?array
    {
        // Re-checked on every render: the id comes from the browser.
        if ($this->studentId === null || ! in_array((int) $this->studentId, $this->allowedStudentIds(), true)) {
            return null;
        }

        return app(ChildBusLocator::class)->forStudent((int) $this->studentId);
    }

    /** @return list<array<string, mixed>> */
    public function mapPositions(): array
    {
        $info = $this->busInfo();

        if ($info === null || $info['position'] === null) {
            return [];
        }

        return [['label' => (string) $info['vehicle']] + $info['position']];
    }

    public function refresh(): void
    {
        $this->dispatch('transport-positions', positions: $this->mapPositions());
    }
}
