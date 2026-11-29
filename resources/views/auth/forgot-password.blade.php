@extends('layouts.auth')

@section('title', 'Reset password')

@section('content')
    <section class="auth-card" aria-labelledby="reset-request-title">
        <div class="brand-mark" aria-hidden="true">SE</div>
        <p class="eyebrow">Account recovery</p>
        <h1 id="reset-request-title">Reset your password</h1>
        <p class="muted">Enter your account email. If it matches an account, a reset link will be sent.</p>

        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="error-box" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="auth-form">
            @csrf
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email">
            <button class="button button-primary" type="submit">Send reset link</button>
        </form>

        <a class="text-link" href="{{ route('login') }}">Back to sign in</a>
    </section>
@endsection
