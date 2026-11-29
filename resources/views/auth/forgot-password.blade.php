<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['pageTitle' => 'Atur Ulang Kata Sandi - SEPAKAT'])
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-brand" href="{{ route('login') }}"><span class="brand-mark" aria-hidden="true">S</span> SEPAKAT</a>
        <h1>{{ __('pages.auth.password.forgot_title') }}</h1>
        <p>{{ __('pages.auth.password.forgot_description') }}</p>
        @if (session('status'))<x-alert type="success">{{ session('status') }}</x-alert>@endif
        <form method="POST" action="{{ route('password.email') }}" class="auth-form">
            @csrf
            <label class="form-field"><span>{{ __('pages.auth.password.email') }}</span><input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <x-button type="submit" variant="primary">{{ __('pages.auth.password.send_link') }}</x-button>
        </form>
        <p class="auth-switch"><a href="{{ route('login') }}">{{ __('pages.auth.password.back_to_login') }}</a></p>
    </main>
</body>
</html>
