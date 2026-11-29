<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['pageTitle' => 'Masuk - SEPAKAT'])
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-brand" href="{{ route('login') }}"><span class="brand-mark" aria-hidden="true">S</span> SEPAKAT</a>
        <h1>{{ __('pages.auth.login.title') }}</h1>
        <p>{{ __('pages.auth.login.description') }}</p>
        @if (session('status'))<x-alert type="success">{{ session('status') }}</x-alert>@endif
        <form method="POST" action="{{ route('login.store') }}" class="auth-form">
            @csrf
            <label class="form-field"><span>{{ __('pages.auth.login.email') }}</span><input type="email" name="user_email" value="{{ old('user_email') }}" required autofocus autocomplete="email">@error('user_email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field">
                <span>{{ __('pages.auth.login.role') }}</span>
                <select name="role" required>
                    <option value="" disabled @selected(! old('role'))>{{ __('pages.auth.login.choose_role') }}</option>
                    <option value="client" @selected(old('role') === 'client')>{{ __('pages.auth.login.client') }}</option>
                    <option value="vendor" @selected(old('role') === 'vendor')>{{ __('pages.auth.login.vendor') }}</option>
                    <option value="admin" @selected(old('role') === 'admin')>{{ __('pages.auth.login.admin') }}</option>
                </select>
                @error('role')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field"><span>{{ __('pages.auth.login.password') }}</span><input type="password" name="password" required autocomplete="current-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <a class="forgot-password-link" href="{{ route('password.request') }}">{{ __('pages.auth.login.forgot_password') }}</a>
            <x-button type="submit" variant="primary">{{ __('pages.auth.login.submit') }}</x-button>
        </form>
        <p class="auth-switch">{{ __('pages.auth.login.no_account') }} <a href="{{ route('register') }}">{{ __('pages.auth.login.register') }}</a></p>
    </main>
</body>
</html>
