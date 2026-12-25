<x-filament-panels::page>
    {{ $this->form }}

    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('transport::transport.views.current_assignments') }}</h2>
        <table class="mt-4 w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                <tr>
                    <th class="py-2">{{ __('transport::transport.views.student') }}</th>
                    <th class="py-2">{{ __('transport::transport.views.route') }}</th>
                    <th class="py-2">{{ __('transport::transport.views.pickup_point') }}</th>
                    <th class="py-2">{{ __('transport::transport.views.vehicle') }}</th>
                    <th class="py-2 text-right">{{ __('transport::transport.views.fare') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($this->recentAssignments() as $row)
                    <tr>
                        <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row->student?->full_name ?? '—' }}</td>
                        <td class="py-2">{{ $row->route?->title ?? '—' }}</td>
                        <td class="py-2 text-gray-500">{{ $row->stoppage?->name ?? '—' }}</td>
                        <td class="py-2 text-gray-500">{{ $row->vehicle?->vehicle_number ?? '—' }}</td>
                        <td class="py-2 text-right font-semibold">{{ \Classivo\Core\Support\Preset::get('currency_symbol', '₹') }} {{ number_format((float) $row->fare, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-center text-gray-500">{{ __('transport::transport.views.no_assignments') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
