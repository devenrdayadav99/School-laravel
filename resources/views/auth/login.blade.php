@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
    <section class="auth-card" aria-labelledby="login-title">
        <div class="brand-mark" aria-hidden="true">SE</div>
        <p class="eyebrow">School ERP</p>
        <h1 id="login-title">Welcome back</h1>
        <p class="muted">Sign in with the account provided by your organization.</p>

        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="error-box" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="auth-form">
            @csrf
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email">

            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">

            <label class="checkbox-row" for="remember">
                <input id="remember" name="remember" type="checkbox" value="1">
                <span>Remember me</span>
            </label>

            <button class="button button-primary" type="submit">Sign in</button>
        </form>

        <a class="text-link" href="{{ route('password.request') }}">Forgot your password?</a>
        <p class="footer-note">Accounts are created by authorized administrators.</p>
    </section>
@endsection
