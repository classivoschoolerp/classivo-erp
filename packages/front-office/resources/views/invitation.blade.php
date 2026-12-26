@extends('classivo-front-office::layout')

@php($t = fn (string $key, array $r = []) => __('classivo-front-office::front-office.public.invitation.'.$key, $r))
@section('title', $event->title)

@section('content')
    <div class="card">
        <p>{{ $t('hello', ['name' => $invitee->name]) }}</p>
        <dl>
            @if ($event->event_at)<dt>{{ $t('when') }}</dt><dd>{{ $event->event_at->format('d M Y, H:i') }}</dd>@endif
            @if ($event->venue)<dt>{{ $t('where') }}</dt><dd>{{ $event->venue }}</dd>@endif
            <dt>{{ $t('your_response') }}</dt>
            <dd>{{ \Classivo\FrontOffice\Support\FrontOffice::label('rsvp', $invitee->rsvp_status) }}</dd>
        </dl>

        @if ($event->acceptsRsvp())
            <form method="POST" action="{{ route('classivo-front-office.invitation.rsvp', $invitee->token) }}">
                @csrf
                <label>{{ $t('will_you_attend') }}</label>
                <select name="rsvp_status">
                    @foreach (['yes', 'no', 'maybe'] as $s)
                        <option value="{{ $s }}" @selected($invitee->rsvp_status === $s)>{{ \Classivo\FrontOffice\Support\FrontOffice::label('rsvp', $s) }}</option>
                    @endforeach
                </select>
                <label>{{ $t('headcount') }}</label>
                <input type="number" name="rsvp_headcount" min="1" max="{{ 1 + (int) $invitee->guest_count }}" value="{{ $invitee->rsvp_headcount ?? 1 + (int) $invitee->guest_count }}">
                <button type="submit">{{ $t('send') }}</button>
            </form>
        @else
            <div class="alert note" style="margin-top:16px">{{ $t('closed') }}</div>
        @endif
    </div>
@endsection
