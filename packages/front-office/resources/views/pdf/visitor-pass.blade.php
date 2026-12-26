<!DOCTYPE html><html lang="{{ str_replace('_', '-', app()->getLocale()) }}"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111}h1{font-size:18px;margin:0}h2{font-size:14px;margin:4px 0 14px;color:#444}table{width:100%;border-collapse:collapse}td{padding:5px 4px;border-bottom:1px solid #ddd}td.l{width:38%;color:#555}.sig{margin-top:40px}.sig td{border:0;padding-top:30px;text-align:center}</style></head><body>
@php($t = fn (string $k) => __('classivo-front-office::front-office.pdf.'.$k))
<h1>{{ $school }}</h1>
<h2>{{ $t('visitor_pass') }}</h2>
<table>
<tr><td class="l">{{ $t('token') }}</td><td><strong>{{ $visitor->token_no }}</strong></td></tr>
<tr><td class="l">{{ $t('name') }}</td><td>{{ $visitor->name }}</td></tr>
<tr><td class="l">{{ $t('phone') }}</td><td>{{ $visitor->phone ?: '-' }}</td></tr>
<tr><td class="l">{{ $t('purpose') }}</td><td>{{ $visitor->purpose?->name ?: '-' }}</td></tr>
<tr><td class="l">{{ $t('meeting_with') }}</td><td>{{ $visitor->meeting_with_label ?: '-' }}</td></tr>
<tr><td class="l">{{ $t('persons') }}</td><td>{{ $visitor->num_persons }}</td></tr>
<tr><td class="l">{{ $t('date') }}</td><td>{{ $visitor->date?->format('d M Y') }}</td></tr>
<tr><td class="l">{{ $t('in_time') }}</td><td>{{ $visitor->in_time ? substr((string) $visitor->in_time, 0, 5) : '-' }}</td></tr>
</table>
<table class="sig"><tr><td>{{ $t('visitor_signature') }}</td><td>{{ $t('authorised_by') }}</td></tr></table>
</body></html>
