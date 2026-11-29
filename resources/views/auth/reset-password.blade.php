<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['pageTitle' => 'Kata Sandi Baru - SEPAKAT'])
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-brand" href="{{ route('login') }}"><span class="brand-mark" aria-hidden="true">S</span> SEPAKAT</a>
        <h1>{{ __('pages.auth.password.new_title') }}</h1>
        <p>{{ __('pages.auth.password.new_description') }}</p>
        <form method="POST" action="{{ route('password.store') }}" class="auth-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="form-field"><span>{{ __('pages.auth.password.email') }}</span><input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>{{ __('pages.auth.password.new_password') }}</span><input type="password" name="password" required minlength="8" autocomplete="new-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>{{ __('pages.auth.password.confirm_password') }}</span><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">@error('password_confirmation')<small class="field-error">{{ $message }}</small>@enderror</label>
            <x-button type="submit" variant="primary">{{ __('pages.auth.password.reset') }}</x-button>
        </form>
        <p class="auth-switch"><a href="{{ route('login') }}">{{ __('pages.auth.password.back_to_login') }}</a></p>
    </main>
</body>
</html>
