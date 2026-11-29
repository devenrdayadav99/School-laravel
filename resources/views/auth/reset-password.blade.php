@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
    <section class="auth-card" aria-labelledby="reset-title">
        <div class="brand-mark" aria-hidden="true">SE</div>
        <p class="eyebrow">Account recovery</p>
        <h1 id="reset-title">Choose a new password</h1>

        @if ($errors->any())
            <div class="error-box" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="auth-form">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required autocomplete="email" inputmode="email">

            <label for="password">New password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">

            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">

            <button class="button button-primary" type="submit">Update password</button>
        </form>
    </section>
@endsection
