@php $t = fn (string $key, array $r = []) => __('classivo-communication::communication.'.$key, $r); @endphp
<x-filament-panels::page>
    {{ $this->form }}

    <div class="fi-section overflow-x-auto rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t('reports.homework_wise') }}</h2>
        <table class="mt-4 w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10">
                <tr>
                    <th class="py-2">{{ $t('fields.title') }}</th><th>{{ $t('fields.class_section') }}</th><th>{{ $t('fields.subject_master') }}</th>
                    <th>{{ $t('fields.submission_date') }}</th><th>{{ $t('reports.total') }}</th><th>{{ $t('fields.handed_in') }}</th>
                    <th>{{ $t('reports.pending') }}</th><th>{{ $t('reports.evaluated') }}</th><th>%</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($this->homeworkSummary() as $row)
                    <tr>
                        <td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row['title'] }}</td><td>{{ $row['class_section'] }}</td><td>{{ $row['subject'] }}</td>
                        <td>{{ $row['due'] }}</td><td>{{ $row['total'] }}</td><td>{{ $row['handed_in'] }}</td><td>{{ $row['pending'] }}</td><td>{{ $row['evaluated'] }}</td><td>{{ $row['percent'] }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-4 text-center text-gray-500">{{ $t('reports.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="fi-section overflow-x-auto rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $t('reports.student_wise') }}</h2>
        @if (! $this->selectedClassSectionId())
            <p class="mt-3 text-sm text-gray-500">{{ $t('reports.pick_section') }}</p>
        @else
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10">
                    <tr><th class="py-2">{{ $t('fields.student') }}</th><th>{{ $t('reports.assigned') }}</th><th>{{ $t('fields.handed_in') }}</th><th>{{ $t('reports.pending') }}</th><th>{{ $t('reports.evaluated') }}</th><th>{{ $t('reports.average') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($this->studentSummary() as $row)
                        <tr><td class="py-2 font-medium text-gray-950 dark:text-white">{{ $row['student'] }}</td><td>{{ $row['assigned'] }}</td><td>{{ $row['handed_in'] }}</td><td>{{ $row['pending'] }}</td><td>{{ $row['evaluated'] }}</td><td>{{ $row['average'] ?? '-' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-filament-panels::page>
