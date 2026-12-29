<x-filament-panels::page>
    @php $exam = $this->exam(); @endphp

    <x-filament::section :heading="\Classivo\OnlineExams\Support\L::t('select_exam')">
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-72">
                <select wire:model.live="examId" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800">
                    <option value="">{{ \Classivo\OnlineExams\Support\L::t('choose_exam') }}</option>
                    @foreach ($this->examOptions() as $id => $title)
                        <option value="{{ $id }}">{{ $title }}</option>
                    @endforeach
                </select>
            </div>
            @if ($exam)
                <x-filament::button color="gray" wire:click="autoSubmitExpired">{{ \Classivo\OnlineExams\Support\L::t('auto_submit_expired') }}</x-filament::button>
                <x-filament::button color="gray" wire:click="rerank">{{ \Classivo\OnlineExams\Support\L::t('rerank') }}</x-filament::button>
                @if (\Classivo\OnlineExams\Support\Authorize::can('publish_results'))
                    <x-filament::button color="success" wire:click="publish(true)" wire:confirm="{{ \Classivo\OnlineExams\Support\L::t('confirm') }}">{{ \Classivo\OnlineExams\Support\L::t('publish_results') }}</x-filament::button>
                    <x-filament::button color="warning" wire:click="publish(false)" wire:confirm="{{ \Classivo\OnlineExams\Support\L::t('confirm') }}">{{ \Classivo\OnlineExams\Support\L::t('unpublish_results') }}</x-filament::button>
                @endif
            @endif
        </div>
    </x-filament::section>

    @if ($exam)
        <x-filament::section :heading="\Classivo\OnlineExams\Support\L::t('attempts')">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left text-xs uppercase text-gray-500">
                            <th class="py-2 pr-3">{{ \Classivo\OnlineExams\Support\L::t('rank') }}</th>
                            <th class="py-2 pr-3">{{ \Classivo\OnlineExams\Support\L::t('student') }}</th>
                            <th class="py-2 pr-3">{{ \Classivo\OnlineExams\Support\L::t('score') }}</th>
                            <th class="py-2 pr-3">%</th>
                            <th class="py-2 pr-3">{{ \Classivo\OnlineExams\Support\L::t('tally') }}</th>
                            <th class="py-2 pr-3">{{ \Classivo\OnlineExams\Support\L::t('result') }}</th>
                            <th class="py-2">{{ \Classivo\OnlineExams\Support\L::t('status_label') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->attemptRows() as $row)
                            <tr class="border-b border-gray-100 dark:border-white/10">
                                <td class="py-2 pr-3">{{ $row['rank'] }}</td>
                                <td class="py-2 pr-3">{{ $row['student'] }}</td>
                                <td class="py-2 pr-3">{{ $row['score'] }}</td>
                                <td class="py-2 pr-3">{{ $row['percentage'] }}</td>
                                <td class="py-2 pr-3">{{ $row['tally'] }}</td>
                                <td class="py-2 pr-3">{{ $row['result'] }}</td>
                                <td class="py-2">{{ $row['status'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-4 text-center text-gray-500">{{ \Classivo\OnlineExams\Support\L::t('no_attempts') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        @if (\Classivo\OnlineExams\Support\Authorize::can('grade') && $this->pendingAnswers()->isNotEmpty())
            <x-filament::section :heading="\Classivo\OnlineExams\Support\L::t('pending_grading')">
                <div class="space-y-4">
                    @foreach ($this->pendingAnswers() as $answer)
                        <div class="rounded-lg border border-gray-200 p-4 dark:border-white/10" wire:key="grade-{{ $answer->id }}">
                            <p class="text-xs text-gray-500">{{ $answer->attempt->student?->full_name }}</p>
                            <div class="prose mt-1 max-w-none text-sm dark:prose-invert">{!! str($answer->question->question_text)->sanitizeHtml() !!}</div>
                            <p class="mt-2 whitespace-pre-line rounded bg-gray-50 p-2 text-sm dark:bg-white/5">{{ $answer->answer_text }}</p>
                            <div class="mt-2 flex items-center gap-2">
                                <input type="number" step="0.25" min="0" wire:model="grades.{{ $answer->id }}" class="fi-input w-28 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" placeholder="{{ \Classivo\OnlineExams\Support\L::t('marks') }}">
                                <x-filament::button size="sm" wire:click="saveGrade({{ $answer->id }})">{{ \Classivo\OnlineExams\Support\L::t('save_grade') }}</x-filament::button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif
    @endif
</x-filament-panels::page>
