@php $t = fn (string $k, array $r = []) => \Classivo\OnlineExams\Support\L::t($k, $r); @endphp
<x-filament-panels::page>
    <x-filament::section :heading="$t('nav_child_results')">
        @php $attempts = $this->attempts(); @endphp
        @if ($attempts->isEmpty())
            <p class="text-sm text-gray-500">{{ $t('no_child_results') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left text-xs uppercase text-gray-500">
                            <th class="py-2 pr-3">{{ $t('student') }}</th>
                            <th class="py-2 pr-3">{{ $t('exam') }}</th>
                            <th class="py-2 pr-3">{{ $t('score') }}</th>
                            <th class="py-2 pr-3">%</th>
                            <th class="py-2 pr-3">{{ $t('rank') }}</th>
                            <th class="py-2">{{ $t('result') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attempts as $a)
                            <tr class="border-b border-gray-100 dark:border-white/10" wire:key="a-{{ $a->id }}">
                                <td class="py-2 pr-3">{{ $a->student?->full_name }}</td>
                                <td class="py-2 pr-3">{{ $a->onlineExam?->title }}</td>
                                <td class="py-2 pr-3">{{ $this->num($a->score) }} / {{ $this->num($a->total_marks) }}</td>
                                <td class="py-2 pr-3">{{ $a->percentage() }}%</td>
                                <td class="py-2 pr-3">{{ $a->rank ?? '-' }}</td>
                                <td class="py-2">{{ $a->is_passed ? $t('pass') : $t('fail') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
