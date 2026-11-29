<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['pageTitle' => 'Daftar - SEPAKAT'])
</head>
<body class="auth-page">
    <main class="auth-card auth-register-card">
        <a class="auth-brand" href="{{ route('register') }}"><span class="brand-mark" aria-hidden="true">S</span> SEPAKAT</a>
        <h1>{{ __('pages.auth.register.title') }}</h1>
        <p>{{ __('pages.auth.register.description') }}</p>
        <form method="POST" action="{{ route('register.store') }}" class="auth-form register-form" enctype="multipart/form-data">
            @csrf
            <label class="form-field">
                <span>{{ __('pages.auth.register.name') }} <b>*</b></span>
                <input type="text" name="user_name" value="{{ old('user_name') }}" required maxlength="100" autocomplete="name">
                @error('user_name')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>{{ __('pages.auth.register.email') }} <b>*</b></span>
                <input type="email" name="user_email" value="{{ old('user_email') }}" required maxlength="255" autocomplete="email">
                @error('user_email')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>{{ __('pages.auth.register.role') }} <b>*</b></span>
                <select name="role" required>
                    <option value="" disabled @selected(! old('role'))>{{ __('pages.auth.register.choose_role') }}</option>
                    <option value="client" @selected(old('role') === 'client')>{{ __('pages.auth.register.client') }}</option>
                    <option value="vendor" @selected(old('role') === 'vendor')>{{ __('pages.auth.register.vendor') }}</option>
                </select>
                @error('role')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>{{ __('pages.auth.register.password') }} <b>*</b></span>
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
                @error('password')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>{{ __('pages.auth.register.confirm_password') }} <b>*</b></span>
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                @error('password_confirmation')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>{{ __('pages.auth.register.business_name') }} <b>*</b></span>
                <input type="text" name="business_name" value="{{ old('business_name') }}" required maxlength="150" autocomplete="organization">
                @error('business_name')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>{{ __('pages.auth.register.business_category') }} <b>*</b></span>
                <input type="text" name="business_category" value="{{ old('business_category') }}" required maxlength="100" autocomplete="off">
                @error('business_category')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>{{ __('pages.auth.register.nib') }} <b>*</b></span>
                <input type="text" name="nib" value="{{ old('nib') }}" required minlength="13" maxlength="13" pattern="[0-9]{13}" inputmode="numeric" autocomplete="off">
                <small class="field-hint">{{ __('pages.auth.register.nib_help') }}</small>
                @error('nib')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>{{ __('pages.auth.register.nib_document') }} <b>*</b></span>
                <input class="file-input" type="file" name="nib_document" required accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                <small class="field-hint">{{ __('pages.auth.register.file_help') }}</small>
                @error('nib_document')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field form-field-full">
                <span>{{ __('pages.auth.register.business_address') }} <b>*</b></span>
                <textarea name="business_address" rows="3" required maxlength="2000" autocomplete="street-address">{{ old('business_address') }}</textarea>
                @error('business_address')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <div class="register-submit form-field-full">
                <x-button type="submit" variant="primary">{{ __('pages.auth.register.submit') }}</x-button>
            </div>
        </form>
        <p class="auth-switch">{{ __('pages.auth.register.has_account') }} <a href="{{ route('login') }}">{{ __('pages.auth.register.login') }}</a></p>
    </main>
</body>
</html>
