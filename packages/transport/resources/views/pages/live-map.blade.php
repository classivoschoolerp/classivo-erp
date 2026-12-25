<x-filament-panels::page>
    <div wire:poll.{{ (int) config('transport.gps.refresh_seconds', 15) }}s="refresh">
        @include('transport::partials.map', ['stops' => [], 'positions' => $this->mapPositions()])

        <div class="fi-section mt-6 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr>
                        <th class="py-2">{{ __('transport::transport.views.vehicle') }}</th>
                        <th class="py-2">{{ __('transport::transport.views.driver') }}</th>
                        <th class="py-2">{{ __('transport::transport.gps.status') }}</th>
                        <th class="py-2">{{ __('transport::transport.gps.last_seen') }}</th>
                        <th class="py-2 text-right">{{ __('transport::transport.gps.speed') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->vehicleRows() as $row)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row['vehicle'] }}</td>
                            <td class="py-2 text-gray-500">{{ $row['driver'] }}</td>
                            <td class="py-2">{{ __('transport::transport.gps.statuses.'.$row['status']) }}</td>
                            <td class="py-2 text-gray-500">{{ $row['last_seen'] ?? '—' }}</td>
                            <td class="py-2 text-right">{{ $row['speed'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-gray-500">{{ __('transport::transport.views.no_vehicles') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
