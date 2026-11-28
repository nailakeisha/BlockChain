<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password - SEPAKAT</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-brand" href="{{ route('login') }}"><span class="brand-mark">S</span> SEPAKAT</a>
        <h1>Reset your password</h1>
        <p>Enter your account email and we’ll send you a password reset link.</p>
        @if (session('status'))
            <div class="auth-status" role="status">{{ session('status') }}</div>
        @endif
        <form method="POST" action="{{ route('password.email') }}" class="auth-form">
            @csrf
            <label class="form-field"><span>Email address</span><input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <button class="primary-button" type="submit">Send Reset Link</button>
        </form>
        <p class="auth-switch"><a href="{{ route('login') }}">Back to Login</a></p>
    </main>
</body>
</html>
