<x-filament-panels::page>
    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('transport::transport.views.expiry_alerts') }}</h2>
            <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('transport::transport.views.expiry_hint', ['days' => config('transport.expiry_alert_days', 30)]) }}</span>
        </div>
        <table class="mt-4 w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                <tr>
                    <th class="py-2">{{ __('transport::transport.views.vehicle') }}</th>
                    <th class="py-2">{{ __('transport::transport.views.document') }}</th>
                    <th class="py-2">{{ __('transport::transport.views.expires_on') }}</th>
                    <th class="py-2 text-right">{{ __('transport::transport.views.days_left') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($this->documentExpiryAlerts() as $row)
                    <tr>
                        <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row->vehicle_number }}</td>
                        <td class="py-2">{{ $row->document }}</td>
                        <td class="py-2 text-gray-500">{{ $row->expires_on }}</td>
                        <td @class(['py-2 text-right font-semibold', 'text-danger-600 dark:text-danger-400' => $row->days_left !== null && $row->days_left <= (int) config('transport.expiry_alert_days', 30)])>
                            {{ $row->days_left === null ? '—' : $row->days_left }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-center text-gray-500">{{ __('transport::transport.views.no_expiring', ['days' => config('transport.expiry_alert_days', 30)]) }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('transport::transport.views.route_wise') }}</h2>
        @forelse ($this->routeWiseStudents() as $route)
            <div class="mt-4">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ $route->route }}</h3>
                    <span class="rounded-full bg-primary-50 px-2 text-xs text-primary-700 dark:bg-primary-500/10 dark:text-primary-400">{{ __('transport::transport.views.students_count', ['count' => $route->count]) }}</span>
                </div>
                <table class="mt-2 w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        <tr>
                            <th class="py-2">{{ __('transport::transport.views.student') }}</th>
                            <th class="py-2">{{ __('transport::transport.views.admission_no') }}</th>
                            <th class="py-2">{{ __('transport::transport.views.pickup_point') }}</th>
                            <th class="py-2 text-right">{{ __('transport::transport.views.fare') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @forelse ($route->students as $s)
                            <tr>
                                <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $s->name }}</td>
                                <td class="py-2 text-gray-500">{{ $s->admission_no }}</td>
                                <td class="py-2 text-gray-500">{{ $s->stoppage }}</td>
                                <td class="py-2 text-right">{{ \Classivo\Core\Support\Preset::get('currency_symbol', '₹') }} {{ number_format($s->fare, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-2 text-center text-gray-500">{{ __('transport::transport.views.no_riders') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @empty
            <p class="mt-4 text-sm text-gray-500">{{ __('transport::transport.views.no_routes') }}</p>
        @endforelse
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('transport::transport.views.vehicle_wise') }}</h2>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr>
                        <th class="py-2">{{ __('transport::transport.views.vehicle') }}</th>
                        <th class="py-2">{{ __('transport::transport.views.driver') }}</th>
                        <th class="py-2">{{ __('transport::transport.views.routes') }}</th>
                        <th class="py-2 text-right">{{ __('transport::transport.views.riders') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->vehicleList() as $row)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row->vehicle_number }}</td>
                            <td class="py-2 text-gray-500">{{ $row->driver }}</td>
                            <td class="py-2 text-gray-500">{{ $row->routes }}</td>
                            <td class="py-2 text-right font-semibold">{{ $row->riders }} / {{ $row->capacity }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-gray-500">{{ __('transport::transport.views.no_vehicles') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('transport::transport.views.driver_list') }}</h2>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    <tr>
                        <th class="py-2">{{ __('transport::transport.views.driver') }}</th>
                        <th class="py-2">{{ __('transport::transport.views.phone') }}</th>
                        <th class="py-2">{{ __('transport::transport.views.licence') }}</th>
                        <th class="py-2">{{ __('transport::transport.views.expiry') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->driverList() as $row)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row->name }}</td>
                            <td class="py-2 text-gray-500">{{ $row->phone }}</td>
                            <td class="py-2 text-gray-500">{{ $row->license }}</td>
                            <td class="py-2 text-gray-500">{{ $row->license_expiry }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-gray-500">{{ __('transport::transport.views.no_drivers') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
