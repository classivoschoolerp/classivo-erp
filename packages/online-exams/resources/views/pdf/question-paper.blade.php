@php $t = fn (string $k, array $r = []) => \Classivo\OnlineExams\Support\L::t($k, $r); $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $withAnswers ? $t('answer_key') : $t('question_paper') }} - {{ $exam->title }}</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #111; margin: 0; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { font-size: 18px; margin: 0; }
        .header h2 { font-size: 14px; margin: 4px 0 0; font-weight: normal; }
        .meta { width: 100%; margin: 8px 0 14px; font-size: 11px; }
        .meta td { padding: 2px 4px; }
        .badge { display: inline-block; background: #eef; border: 1px solid #99c; border-radius: 3px; padding: 0 4px; font-size: 10px; }
        .q { margin-bottom: 12px; page-break-inside: avoid; }
        .q-head { font-weight: bold; }
        .q-marks { float: right; color: #555; font-weight: normal; }
        ol.opts { margin: 4px 0 0 18px; padding: 0; }
        ol.opts li { margin: 2px 0; }
        .correct { color: #0a7a0a; font-weight: bold; }
        .answer-line { margin-top: 4px; color: #333; }
        .instructions { border: 1px solid #ccc; padding: 6px 8px; margin-bottom: 12px; font-size: 11px; background: #fafafa; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $school?->name }}</h1>
        @if ($branch)<div>{{ $branch->name }}</div>@endif
        <h2>{{ $withAnswers ? $t('answer_key') : $t('question_paper') }} - {{ $exam->title }}</h2>
    </div>

    <table class="meta">
        <tr>
            <td><strong>{{ $t('subject') }}:</strong> {{ $exam->subject?->name ?? '-' }}</td>
            <td><strong>{{ $t('class') }}:</strong> {{ $exam->schoolClass?->name ?? '-' }}</td>
            <td style="text-align:right;"><strong>{{ $t('duration') }}:</strong> {{ $exam->duration_minutes }} min</td>
        </tr>
        <tr>
            <td><strong>{{ $t('questions') }}:</strong> {{ $questions->count() }}</td>
            <td><strong>{{ $t('total_marks') }}:</strong> {{ $n($exam->total_marks) }}</td>
            <td style="text-align:right;"><strong>{{ $t('pass_marks') }}:</strong> {{ $n($exam->pass_marks) }}</td>
        </tr>
    </table>

    @if ($exam->instructions)
        <div class="instructions"><strong>{{ $t('instructions') }}:</strong> {!! str($exam->instructions)->sanitizeHtml() !!}</div>
    @endif

    @forelse ($questions as $i => $q)
        <div class="q">
            <div class="q-head">
                <span class="q-marks">[{{ $n($q->pivot->marks) }} {{ $t('marks') }}]</span>
                Q{{ $i + 1 }}. {!! str($q->question_text)->sanitizeHtml() !!}
                <span class="badge">{{ \Classivo\OnlineExams\Models\QuestionBank::typeOptions()[$q->type] ?? $q->type }}</span>
            </div>

            @if ($q->options->isNotEmpty())
                <ol class="opts" type="A">
                    @foreach ($q->options as $opt)
                        <li class="{{ $withAnswers && $opt->is_correct ? 'correct' : '' }}">
                            {{ $opt->option_text }}
                            @if ($withAnswers && $opt->is_correct) &nbsp;&#10004; @endif
                        </li>
                    @endforeach
                </ol>
            @elseif ($withAnswers && $q->correct_answer)
                <div class="answer-line">{{ $t('answer') }}: <span class="correct">{{ $q->correct_answer }}</span></div>
            @elseif (! $withAnswers && in_array($q->type, ['fill_blank', 'numeric', 'short_answer', 'long_answer']))
                <div class="answer-line">{{ $t('answer') }}: ______________________________</div>
            @endif
        </div>
    @empty
        <p>{{ $t('error.no_questions') }}</p>
    @endforelse
</body>
</html>
