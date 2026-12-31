@php
    $s = $this->stats();
    $t = fn (string $key, array $r = []) => __('classivo-communication::communication.'.$key, $r);
@endphp
<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['total', $s['total']], ['open', $s['open']], ['in_progress', $s['in_progress']], ['resolved', $s['resolved']], ['avg_rating', $s['avg_rating']], ['response_rate', $s['response_rate'].'%'], ['resolution_rate', $s['resolution_rate'].'%'], ['campaigns_open', $s['campaigns_open']]] as [$key, $value])
            <div class="fi-section rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="text-sm text-gray-500">{{ $t('reports.'.$key) }}</div>
                <div class="text-2xl font-semibold text-gray-950 dark:text-white" data-stat="{{ $key }}">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ([['by_teacher', 'teacher', 'reports.by_teacher'], ['by_category', 'category', 'reports.by_category']] as [$block, $label, $heading])
            <div class="fi-section rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t($heading) }}</h2>
                <ul class="mt-3 divide-y divide-gray-100 text-sm dark:divide-white/5">
                    @forelse ($s[$block] as $row)
                        <li class="flex justify-between py-2"><span>{{ $row[$label] }}</span><span>{{ $row['avg_rating'] }} ({{ $row['submissions'] }})</span></li>
                    @empty
                        <li class="py-3 text-gray-500">{{ $t('reports.none') }}</li>
                    @endforelse
                </ul>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
