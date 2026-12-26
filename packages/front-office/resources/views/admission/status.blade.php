@extends('classivo-front-office::layout')

@php($t = fn (string $key, array $r = []) => __('classivo-front-office::front-office.public.admission.'.$key, $r))
@section('title', $t('status_title'))

@section('content')
    @if (session('submitted'))
        <div class="alert ok">
            {{ session('success_message') ?: $t('submitted') }}
            @if ($application)<br>{{ $t('keep_number') }} <strong>{{ $application->application_no }}</strong>@endif
        </div>
    @endif

    @if ($lookupEnabled)
        <form method="POST" action="{{ route('classivo-front-office.admission.status') }}" class="card" style="margin-bottom:16px">
            @csrf
            <label>{{ $t('application_no') }}</label>
            <input type="text" name="application_no" value="{{ $application_no }}" required>
            <label>{{ $t('verifier') }}</label>
            <input type="text" name="verifier" autocomplete="off" required>
            <button type="submit">{{ $t('look_up') }}</button>
        </form>
    @endif

    @if ($searched && ! $application)
        <div class="alert err">{{ $t('not_found') }}</div>
    @endif

    @if ($application)
        <div class="card">
            <dl>
                <dt>{{ $t('application_no') }}</dt><dd>{{ $application->application_no }}</dd>
                <dt>{{ $t('applicant') }}</dt><dd>{{ $application->fullName() }}</dd>
                <dt>{{ $t('class_id') }}</dt><dd>{{ $application->schoolClass?->name ?? '-' }}</dd>
                <dt>{{ $t('status') }}</dt><dd>{{ \Classivo\FrontOffice\Support\FrontOffice::label('admission_status', $application->status) }}</dd>
                @if ($fee > 0)
                    <dt>{{ $t('fee') }}</dt><dd>{{ \Classivo\FrontOffice\Support\FrontOffice::label('payment_status', $application->payment_status) }}</dd>
                @endif
                @if ($application->status === 'rejected' && $application->rejected_reason)
                    <dt>{{ $t('reason') }}</dt><dd>{{ $application->rejected_reason }}</dd>
                @endif
            </dl>
        </div>
    @endif
@endsection
