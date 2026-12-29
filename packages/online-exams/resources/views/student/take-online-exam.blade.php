@php $t = fn (string $k, array $r = []) => \Classivo\OnlineExams\Support\L::t($k, $r); @endphp
<x-filament-panels::page>
    @php
        $exam = $this->exam;
        $attempt = $this->attempt;
        $questions = $this->questions;
        $currentQuestion = $questions->get($this->current);
    @endphp

    @if (! $attempt)
        {{-- Intro --}}
        <x-filament::section :heading="$exam?->title">
            <p class="text-sm text-gray-500">
                {{ $t('duration') }}: {{ $exam?->duration_minutes }} min &middot;
                {{ $t('total_marks') }}: {{ $this->num($exam?->total_marks) }} &middot;
                {{ $t('attempts_allowed') }}: {{ $exam?->attempts_allowed }}
            </p>
            @if ($exam?->instructions)
                <div class="prose mt-4 max-w-none text-sm dark:prose-invert">{!! str($exam->instructions)->sanitizeHtml() !!}</div>
            @endif

            @if ($last = $this->lastFinished)
                <p class="mt-4 text-sm">
                    @if ($this->canSeeResult($last))
                        {{ $t('last_attempt_score', ['score' => $this->num($last->score), 'total' => $this->num($last->total_marks)]) }}
                    @else
                        {{ $t('awaiting_results') }}
                    @endif
                </p>
            @endif

            <div class="mt-6">
                <x-filament::button wire:click="startAttempt" icon="heroicon-o-play">{{ $t('start_exam') }}</x-filament::button>
            </div>
        </x-filament::section>

    @elseif ($attempt->isSubmitted())
        {{-- Result --}}
        <x-filament::section :heading="$t('result_for', ['exam' => $exam?->title])">
            @if ($expired || $attempt->status === 'auto_submitted')
                <p class="mb-3 text-sm text-warning-600">{{ $t('time_up') }}</p>
            @endif

            @if ($this->canSeeResult($attempt))
                <div class="mb-3">
                    <x-filament::badge :color="$attempt->is_passed ? 'success' : 'danger'">{{ $attempt->is_passed ? $t('pass') : $t('fail') }}</x-filament::badge>
                </div>
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div><dt class="text-xs uppercase text-gray-500">{{ $t('score') }}</dt><dd class="text-lg font-semibold">{{ $this->num($attempt->score) }} / {{ $this->num($attempt->total_marks) }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">%</dt><dd class="text-lg font-semibold">{{ $attempt->percentage() }}%</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">{{ $t('rank') }}</dt><dd class="text-lg font-semibold">{{ $attempt->rank ?? '-' }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">{{ $t('status_label') }}</dt><dd class="text-lg font-semibold">{{ $t('status.'.$attempt->status) }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">{{ $t('correct') }}</dt><dd class="text-success-600">{{ $attempt->correct_count }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">{{ $t('wrong') }}</dt><dd class="text-danger-600">{{ $attempt->wrong_count }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">{{ $t('unanswered') }}</dt><dd class="text-gray-500">{{ $attempt->unanswered_count }}</dd></div>
                </dl>
                @if ($attempt->needs_review)
                    <p class="mt-3 text-sm text-warning-600">{{ $t('needs_review_note') }}</p>
                @endif
            @else
                <p class="text-sm">{{ $t('submitted_awaiting') }}</p>
            @endif

            <div class="mt-4">
                <x-filament::button tag="a" :href="\Classivo\OnlineExams\Filament\Student\Pages\MyOnlineExams::getUrl()" color="gray">{{ $t('back_to_exams') }}</x-filament::button>
            </div>
        </x-filament::section>

        @if ($this->canSeeAnswerKey($attempt))
            @php $answers = $attempt->answers()->get()->keyBy('question_bank_id'); @endphp
            <x-filament::section :heading="$t('answer_review')">
                <div class="space-y-4">
                    @foreach ($questions as $i => $q)
                        @php $ans = $answers->get($q->id); @endphp
                        <div class="rounded-lg border border-gray-200 p-4 dark:border-white/10" wire:key="rev-{{ $q->id }}">
                            <div class="flex justify-between gap-3 text-sm">
                                <span class="font-medium">Q{{ $i + 1 }}. {!! str($q->question_text)->sanitizeHtml() !!}</span>
                                <span class="shrink-0 text-xs">
                                    @if ($ans?->needs_review) <span class="text-warning-600">{{ $t('pending_review') }}</span>
                                    @elseif ($ans?->is_correct) <span class="text-success-600">{{ $t('correct') }} (+{{ $this->num($ans->marks_awarded) }})</span>
                                    @elseif ($ans && $ans->is_correct === false) <span class="text-danger-600">{{ $t('wrong') }} ({{ $this->num($ans->marks_awarded) }})</span>
                                    @else <span class="text-gray-400">{{ $t('unanswered') }}</span>
                                    @endif
                                </span>
                            </div>
                            @if ($q->options->isNotEmpty())
                                <ul class="mt-2 space-y-1 text-sm">
                                    @foreach ($q->options as $opt)
                                        <li @class(['font-medium text-success-600' => $opt->is_correct, 'text-gray-600 dark:text-gray-400' => ! $opt->is_correct])>
                                            {{ $opt->is_correct ? '[x]' : '[ ]' }} {{ $opt->option_text }}
                                            @if (in_array($opt->id, (array) ($ans?->selected_options ?? []))) <span class="text-xs">({{ $t('your_answer') }})</span> @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @elseif ($q->correct_answer)
                                <p class="mt-2 text-sm">{{ $t('correct_answer') }}: <span class="font-medium text-success-600">{{ $q->correct_answer }}</span>
                                    @if ($ans?->answer_text) &middot; {{ $t('your_answer') }}: {{ $ans->answer_text }} @endif
                                </p>
                            @endif
                            @if ($q->explanation)
                                <div class="mt-2 rounded bg-gray-50 p-2 text-xs text-gray-600 dark:bg-white/5 dark:text-gray-400">{!! str($q->explanation)->sanitizeHtml() !!}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif

    @else
        {{-- In progress --}}
        <div wire:poll.10s="checkTimeout" class="grid gap-4 lg:grid-cols-4">
            <div class="space-y-4 lg:col-span-3">
                <div class="sticky top-0 z-10 flex items-center justify-between rounded-xl bg-primary-600 px-4 py-3 text-white shadow">
                    <span class="text-sm font-medium">{{ $exam?->title }}</span>
                    <span
                        x-data="{ remaining: @js($this->remainingSeconds()), fired: false }"
                        x-init="setInterval(() => { if (remaining > 0) { remaining-- } else if (! fired) { fired = true; $wire.checkTimeout() } }, 1000)"
                        class="font-mono text-lg font-bold"
                    >
                        <span x-text="String(Math.floor(remaining/60)).padStart(2,'0') + ':' + String(remaining%60).padStart(2,'0')"></span>
                    </span>
                </div>

                @if ($currentQuestion)
                    <x-filament::section>
                        <div class="flex justify-between text-xs text-gray-500">
                            <span>{{ $t('question_n_of', ['n' => $this->current + 1, 'total' => $questions->count()]) }}</span>
                            <span>{{ \Classivo\OnlineExams\Models\QuestionBank::typeOptions()[$currentQuestion->type] ?? $currentQuestion->type }} &middot; {{ $this->num($currentQuestion->pivot->marks) }} {{ $t('marks') }}</span>
                        </div>
                        <div class="prose mt-2 max-w-none dark:prose-invert">{!! str($currentQuestion->question_text)->sanitizeHtml() !!}</div>

                        <div class="mt-4 space-y-2" wire:key="q-{{ $currentQuestion->id }}">
                            @if (in_array($currentQuestion->type, ['mcq_single', 'true_false']))
                                @foreach ($currentQuestion->options as $opt)
                                    <label class="flex items-center gap-2 rounded-lg border border-gray-200 p-3 text-sm dark:border-white/10">
                                        <input type="radio" name="q{{ $currentQuestion->id }}" wire:model="responses.{{ $currentQuestion->id }}.options.0" value="{{ $opt->id }}" class="text-primary-600">
                                        {{ $opt->option_text }}
                                    </label>
                                @endforeach
                            @elseif ($currentQuestion->type === 'mcq_multiple')
                                @foreach ($currentQuestion->options as $opt)
                                    <label class="flex items-center gap-2 rounded-lg border border-gray-200 p-3 text-sm dark:border-white/10">
                                        <input type="checkbox" wire:model="responses.{{ $currentQuestion->id }}.options" value="{{ $opt->id }}" class="rounded text-primary-600">
                                        {{ $opt->option_text }}
                                    </label>
                                @endforeach
                            @elseif (in_array($currentQuestion->type, ['long_answer', 'short_answer', 'matching']))
                                <textarea wire:model="responses.{{ $currentQuestion->id }}.text" rows="{{ $currentQuestion->type === 'long_answer' ? 6 : 3 }}" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" placeholder="{{ $t('your_answer') }}"></textarea>
                            @else
                                <input type="text" wire:model="responses.{{ $currentQuestion->id }}.text" class="fi-input block w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-800" placeholder="{{ $t('your_answer') }}">
                            @endif
                        </div>

                        <div class="mt-6 flex flex-wrap gap-2">
                            <x-filament::button color="gray" wire:click="previous" :disabled="$this->current === 0">{{ $t('previous') }}</x-filament::button>
                            <x-filament::button color="danger" wire:click="clearResponse">{{ $t('clear_response') }}</x-filament::button>
                            <x-filament::button color="warning" wire:click="markForReviewAndNext">{{ $t('mark_review_next') }}</x-filament::button>
                            <x-filament::button wire:click="saveAndNext">{{ $t('save_next') }}</x-filament::button>
                            <x-filament::button color="success" wire:click="submit" wire:confirm="{{ $t('confirm_submit') }}">{{ $t('submit_exam') }}</x-filament::button>
                        </div>
                    </x-filament::section>
                @else
                    <x-filament::section><p class="text-center text-sm text-gray-500">{{ $t('error.no_questions') }}</p></x-filament::section>
                @endif
            </div>

            <x-filament::section :heading="$t('palette')">
                <div class="grid grid-cols-5 gap-2">
                    @foreach ($questions as $i => $q)
                        @php
                            $r = $this->responses[$q->id] ?? ['options' => [], 'text' => null, 'review' => false];
                            $answered = ! empty(array_filter((array) $r['options'])) || filled($r['text'] ?? null);
                        @endphp
                        <button type="button" wire:click="goTo({{ $i }})" wire:key="pal-{{ $q->id }}" @class([
                            'flex h-9 w-9 items-center justify-center rounded-lg text-sm font-medium',
                            'ring-2 ring-primary-500' => $this->current === $i,
                            'bg-warning-500 text-white' => ($r['review'] ?? false),
                            'bg-success-500 text-white' => ! ($r['review'] ?? false) && $answered,
                            'bg-gray-200 text-gray-700 dark:bg-white/10 dark:text-gray-300' => ! ($r['review'] ?? false) && ! $answered,
                        ])>{{ $i + 1 }}</button>
                    @endforeach
                </div>
                <ul class="mt-4 space-y-1 text-xs text-gray-500">
                    <li><span class="mr-1 inline-block h-3 w-3 rounded bg-success-500"></span>{{ $t('answered') }}</li>
                    <li><span class="mr-1 inline-block h-3 w-3 rounded bg-warning-500"></span>{{ $t('marked_review') }}</li>
                    <li><span class="mr-1 inline-block h-3 w-3 rounded bg-gray-200 dark:bg-white/10"></span>{{ $t('not_answered') }}</li>
                </ul>
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
