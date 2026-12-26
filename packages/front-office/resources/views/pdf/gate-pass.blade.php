<!DOCTYPE html><html lang="{{ str_replace('_', '-', app()->getLocale()) }}"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111}h1{font-size:18px;margin:0}h2{font-size:14px;margin:4px 0 14px;color:#444}table{width:100%;border-collapse:collapse}td{padding:5px 4px;border-bottom:1px solid #ddd}td.l{width:38%;color:#555}.sig{margin-top:40px}.sig td{border:0;padding-top:30px;text-align:center}</style></head><body>
@php($t = fn (string $k) => __('classivo-front-office::front-office.pdf.'.$k))
<h1>{{ $school }}</h1>
<h2>{{ $t('gate_pass') }}</h2>
<table>
<tr><td class="l">{{ $t('pass_no') }}</td><td><strong>{{ $pass->pass_no }}</strong></td></tr>
<tr><td class="l">{{ $t('student') }}</td><td>{{ $pass->student?->full_name }} ({{ $pass->student?->admission_no }})</td></tr>
<tr><td class="l">{{ $t('date') }}</td><td>{{ $pass->date?->format('d M Y') }}</td></tr>
<tr><td class="l">{{ $t('out_time') }}</td><td>{{ $pass->out_time ? substr((string) $pass->out_time, 0, 5) : '-' }}</td></tr>
<tr><td class="l">{{ $t('expected_return') }}</td><td>{{ $pass->expected_return_time ? substr((string) $pass->expected_return_time, 0, 5) : '-' }}</td></tr>
<tr><td class="l">{{ $t('reason') }}</td><td>{{ $pass->reason ?: '-' }}</td></tr>
<tr><td class="l">{{ $t('guardian') }}</td><td>{{ $pass->guardian_name ?: '-' }} {{ $pass->guardian_phone }}</td></tr>
<tr><td class="l">{{ $t('status') }}</td><td>{{ \Classivo\FrontOffice\Support\FrontOffice::label('gate_status', $pass->status) }}</td></tr>
</table>
<table class="sig"><tr><td>{{ $t('guardian_signature') }}</td><td>{{ $t('authorised_by') }}</td></tr></table>
</body></html>
