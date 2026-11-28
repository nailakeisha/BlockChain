<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In - SEPAKAT</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-brand" href="{{ route('login') }}"><span class="brand-mark">S</span> SEPAKAT</a>
        <h1>Welcome back</h1>
        <p>Sign in to manage your business agreements.</p>
        @if (session('status'))
            <div class="auth-status" role="status">{{ session('status') }}</div>
        @endif
        <form method="POST" action="{{ route('login.store') }}" class="auth-form">
            @csrf
            <label class="form-field"><span>Email address</span><input type="email" name="user_email" value="{{ old('user_email') }}" required autofocus autocomplete="email">@error('user_email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field">
                <span>Account role</span>
                <select name="role" required>
                    <option value="" disabled @selected(! old('role'))>Choose your role</option>
                    <option value="client" @selected(old('role') === 'client')>Client</option>
                    <option value="vendor" @selected(old('role') === 'vendor')>Vendor</option>
                    <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                </select>
                @error('role')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field"><span>Password</span><input type="password" name="password" required autocomplete="current-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <a class="forgot-password-link" href="{{ route('password.request') }}">Forgot password?</a>
            <button class="primary-button" type="submit">Login</button>
        </form>
        <p class="auth-switch">New to SEPAKAT? <a href="{{ route('register') }}">Create an account</a></p>
    </main>
</body>
</html>
