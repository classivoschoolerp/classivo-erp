<x-filament-panels::page>
    {{ $this->form }}

    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('transport::transport.views.route_vehicle_mapping') }}</h2>
        <table class="mt-4 w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                <tr>
                    <th class="py-2">{{ __('transport::transport.views.route') }}</th>
                    <th class="py-2">{{ __('transport::transport.views.vehicle') }}</th>
                    <th class="py-2">{{ __('transport::transport.views.driver') }}</th>
                    <th class="py-2">{{ __('transport::transport.views.shift') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($this->mappings() as $row)
                    <tr>
                        <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row->route?->title ?? '—' }}</td>
                        <td class="py-2">{{ $row->vehicle?->vehicle_number ?? '—' }}</td>
                        {{-- The driver the rest of the system reports for this mapping:
                             this row's own driver, else the vehicle's — the same
                             precedence Classivo\Transport\Support\TransportDrivers gives every other consumer,
                             labelled so the page never implies a choice it did not make. --}}
                        <td class="py-2 text-gray-500">
                            {{ $row->assignedDriver()?->name ?? '—' }}
                            @if ($row->driver_id === null && $row->assignedDriver() !== null)
                                <span class="text-xs text-gray-400">{{ __('transport::transport.views.vehicles_own') }}</span>
                            @endif
                        </td>
                        <td class="py-2 text-gray-500">{{ __('transport::transport.shifts.'.$row->shift) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-center text-gray-500">{{ __('transport::transport.views.no_mappings') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
