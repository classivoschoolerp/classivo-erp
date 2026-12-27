@php($t = fn (string $k, array $r = []) => __('classivo-hostel::hostel.report.'.$k, $r))
<x-filament-panels::page>
    @php($totals = $this->totals())
    <div class="grid gap-6">
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t('by_hostel') }}</h2>
            <p class="mt-1 text-sm text-gray-500">{{ $t('totals', $totals) }}</p>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10">
                    <tr>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.name') }}</th>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.type') }}</th>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.total_beds') }}</th>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.occupied_beds') }}</th>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.available_beds') }}</th>
                        <th class="py-2">{{ $t('occupancy') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->hostels() as $h)
                        <tr>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $h['name'] }}</td>
                            <td class="py-2 text-gray-500">{{ \Classivo\Hostel\Support\Hostel::label('hostel_type', $h['type']) }}</td>
                            <td class="py-2">{{ $h['total'] }}</td>
                            <td class="py-2">{{ $h['occupied'] }}</td>
                            <td class="py-2">{{ $h['available'] }}</td>
                            <td class="py-2">{{ $h['percent'] }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-gray-500">{{ $t('empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t('room_vacancy') }}</h2>
                <select wire:model.live="hostelId" class="rounded-lg border-gray-300 text-sm dark:bg-gray-800">
                    <option value="">{{ $t('all_hostels') }}</option>
                    @foreach ($this->hostels() as $h)
                        <option value="{{ $h['id'] }}">{{ $h['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10">
                    <tr>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.hostel_id') }}</th>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.room_no') }}</th>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.capacity') }}</th>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.occupied_beds') }}</th>
                        <th class="py-2">{{ __('classivo-hostel::hostel.fields.available_beds') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($this->rooms() as $r)
                        <tr>
                            <td class="py-2">{{ $r['hostel'] }}</td>
                            <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $r['room_no'] }}</td>
                            <td class="py-2">{{ $r['capacity'] }}</td>
                            <td class="py-2">{{ $r['occupied'] }}</td>
                            <td class="py-2">{{ $r['available'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-gray-500">{{ $t('empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
