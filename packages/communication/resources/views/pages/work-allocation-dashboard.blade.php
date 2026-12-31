@php
    $s = $this->stats();
    $t = fn (string $key, array $r = []) => __('classivo-communication::communication.'.$key, $r);
@endphp
<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['total', $s['total']], ['open', $s['open']], ['completed', $s['completed']], ['overdue', $s['overdue']]] as [$key, $value])
            <div class="fi-section rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="text-sm text-gray-500">{{ $t('work.'.$key) }}</div>
                <div class="text-2xl font-semibold text-gray-950 dark:text-white" data-stat="{{ $key }}">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t('work.completion', ['rate' => $s['completion_rate']]) }}</h2>
        <ul class="mt-3 flex flex-wrap gap-3 text-sm">
            @foreach ($s['by_status'] as $row)
                <li>{{ $row['label'] }}: <strong>{{ $row['count'] }}</strong></li>
            @endforeach
        </ul>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t('work.overdue_tasks') }}</h2>
            <ul class="mt-3 divide-y divide-gray-100 text-sm dark:divide-white/5">
                @forelse ($s['overdue_list'] as $row)
                    <li class="py-2">{{ $row['title'] }} <span class="text-gray-400">({{ $row['priority'] }}, {{ $row['due'] }}, {{ $row['assignees'] }})</span></li>
                @empty
                    <li class="py-3 text-gray-500">{{ $t('work.none_overdue') }}</li>
                @endforelse
            </ul>
        </div>
        <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t('work.staff_load') }}</h2>
            <ul class="mt-3 divide-y divide-gray-100 text-sm dark:divide-white/5">
                @forelse ($s['staff_load'] as $row)
                    <li class="flex justify-between py-2">
                        <span>{{ $row['staff'] }} @if ($row['on_leave'])<span class="text-xs text-warning-600">({{ $t('work.on_leave') }})</span>@endif</span>
                        <strong>{{ $row['open'] }}</strong>
                    </li>
                @empty
                    <li class="py-3 text-gray-500">{{ $t('work.no_load') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-filament-panels::page>
