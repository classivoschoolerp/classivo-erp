@extends('classivo-front-office::layout')

@php($t = fn (string $key) => __('classivo-front-office::front-office.public.contact.'.$key))
@section('title', $t('title'))

@section('content')
    <form method="POST" action="{{ route('classivo-front-office.contact.store') }}" class="card">
        @csrf
        <div class="hp" aria-hidden="true">
            <label>Website</label>
            <input type="text" name="website" tabindex="-1" autocomplete="off">
        </div>

        <label>{{ $t('name') }} *</label>
        <input type="text" name="name" value="{{ old('name') }}" required>

        <label>{{ $t('email') }}</label>
        <input type="email" name="email" value="{{ old('email') }}">

        <label>{{ $t('phone') }}</label>
        <input type="text" name="phone" value="{{ old('phone') }}">

        <label>{{ $t('subject') }}</label>
        <input type="text" name="subject" value="{{ old('subject') }}">

        <label>{{ $t('message') }} *</label>
        <textarea name="message" rows="5" required>{{ old('message') }}</textarea>

        <button type="submit">{{ $t('send') }}</button>
    </form>
@endsection
