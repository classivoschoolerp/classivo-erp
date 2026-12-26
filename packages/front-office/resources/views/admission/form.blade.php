@extends('classivo-front-office::layout')

@php($t = fn (string $key) => __('classivo-front-office::front-office.public.admission.'.$key))
@section('title', $t('title'))

@section('content')
    <p><a href="{{ route('classivo-front-office.admission.status') }}">{{ $t('check_status') }}</a></p>

    @unless ($enabled)
        <div class="alert note"><strong>{{ $t('closed') }}</strong><br>{{ $t('closed_hint') }}</div>
    @else
        @if ($fee > 0)
            <div class="alert note">{{ $t('fee_notice', ['fee' => number_format($fee, 2)]) }}</div>
        @endif

        <form method="POST" action="{{ route('classivo-front-office.admission.apply') }}" class="card">
            @csrf
            <div class="hp" aria-hidden="true">
                <label>Website</label>
                <input type="text" name="website" tabindex="-1" autocomplete="off">
            </div>
            <label>{{ $t('first_name') }} *</label>
            <input type="text" name="first_name" value="{{ old('first_name') }}" required>

            <label>{{ $t('last_name') }}</label>
            <input type="text" name="last_name" value="{{ old('last_name') }}">

            @if (in_array('gender', $fields, true))
                <label>{{ $t('gender') }}</label>
                <select name="gender">
                    <option value="">{{ $t('select') }}</option>
                    @foreach (['male', 'female', 'other'] as $g)
                        <option value="{{ $g }}" @selected(old('gender') === $g)>{{ $t('genders.'.$g) }}</option>
                    @endforeach
                </select>
            @endif

            @if (in_array('date_of_birth', $fields, true))
                <label>{{ $t('date_of_birth') }}</label>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}">
            @endif

            @if (in_array('class_id', $fields, true))
                <label>{{ $t('class_id') }}</label>
                <select name="class_id">
                    <option value="">{{ $t('select') }}</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            @endif

            @if (in_array('previous_school', $fields, true))
                <label>{{ $t('previous_school') }}</label>
                <input type="text" name="previous_school" value="{{ old('previous_school') }}">
            @endif

            @if (in_array('email', $fields, true))
                <label>{{ $t('email') }}</label>
                <input type="email" name="email" value="{{ old('email') }}">
            @endif

            @if (in_array('phone', $fields, true))
                <label>{{ $t('phone') }}</label>
                <input type="text" name="phone" value="{{ old('phone') }}">
            @endif

            @if (in_array('guardian_name', $fields, true))
                <label>{{ $t('guardian_name') }}</label>
                <input type="text" name="guardian_name" value="{{ old('guardian_name') }}">
            @endif

            @if (in_array('guardian_phone', $fields, true))
                <label>{{ $t('guardian_phone') }}</label>
                <input type="text" name="guardian_phone" value="{{ old('guardian_phone') }}">
            @endif

            @if (in_array('address', $fields, true))
                <label>{{ $t('address') }}</label>
                <textarea name="address" rows="2">{{ old('address') }}</textarea>
            @endif

            @if ($terms)
                <div class="alert note" style="margin-top:16px">{{ $terms }}</div>
            @endif

            <label style="display:flex;gap:8px;align-items:flex-start;font-weight:400">
                <input type="checkbox" name="terms" value="1" style="width:auto;margin-top:3px" @checked(old('terms'))>
                <span>{{ $t('accept') }} *</span>
            </label>

            <button type="submit">{{ $t('submit') }}</button>
        </form>
    @endunless
@endsection
