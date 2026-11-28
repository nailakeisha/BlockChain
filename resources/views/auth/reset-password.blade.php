<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Choose New Password - SEPAKAT</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-brand" href="{{ route('login') }}"><span class="brand-mark">S</span> SEPAKAT</a>
        <h1>Choose a new password</h1>
        <p>Enter your email and a new password for your account.</p>
        <form method="POST" action="{{ route('password.store') }}" class="auth-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="form-field"><span>Email address</span><input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>New password</span><input type="password" name="password" required minlength="8" autocomplete="new-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>Confirm new password</span><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">@error('password_confirmation')<small class="field-error">{{ $message }}</small>@enderror</label>
            <button class="primary-button" type="submit">Reset Password</button>
        </form>
        <p class="auth-switch"><a href="{{ route('login') }}">Back to Login</a></p>
    </main>
</body>
</html>
