@php $t = fn (string $k, array $r = []) => \Classivo\OnlineExams\Support\L::t($k, $r); @endphp
<x-filament-panels::page>
    <x-filament::section :heading="$t('nav_my_exams')">
        @php $rows = $this->rows(); @endphp
        @if ($rows->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $t('no_exams_for_you') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-xs uppercase text-gray-500 dark:border-white/10">
                            <th class="py-2 pr-3">{{ $t('exam') }}</th>
                            <th class="py-2 pr-3">{{ $t('subject') }}</th>
                            <th class="py-2 pr-3">{{ $t('window') }}</th>
                            <th class="py-2 pr-3">{{ $t('total_marks') }}</th>
                            <th class="py-2">{{ $t('status_label') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                        @foreach ($rows as $row)
                            @php $exam = $row['exam']; @endphp
                            @php $last = $row['last']; @endphp
                            <tr wire:key="exam-{{ $exam->id }}">
                                <td class="py-2 pr-3 font-medium">{{ $exam->title }}</td>
                                <td class="py-2 pr-3 text-gray-500">{{ $exam->subject?->name }}</td>
                                <td class="py-2 pr-3 text-xs text-gray-500">{{ $exam->start_at?->format('d M H:i') }} - {{ $exam->end_at?->format('d M H:i') }}</td>
                                <td class="py-2 pr-3 text-gray-500">{{ number_format((float) $exam->total_marks, 0) }}</td>
                                <td class="py-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($last && $last->published)
                                            <x-filament::badge :color="$last->is_passed ? 'success' : 'danger'">
                                                {{ $t('scored', ['score' => rtrim(rtrim(number_format((float) $last->score, 2), '0'), '.')]) }}
                                            </x-filament::badge>
                                        @elseif ($last)
                                            <x-filament::badge color="gray">{{ $t('awaiting_results') }}</x-filament::badge>
                                        @endif
                                        @if ($row['in_progress'])
                                            <x-filament::button tag="a" :href="$row['url']" size="sm" color="warning">{{ $t('resume_exam') }}</x-filament::button>
                                        @elseif ($row['can_start'])
                                            <x-filament::button tag="a" :href="$row['url']" size="sm">{{ $t('open_exam') }}</x-filament::button>
                                        @elseif (! $last)
                                            <x-filament::badge color="gray">{{ $t('not_open') }}</x-filament::badge>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
