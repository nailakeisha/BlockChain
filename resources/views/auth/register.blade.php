<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account - SEPAKAT</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-card auth-register-card">
        <a class="auth-brand" href="{{ route('register') }}"><span class="brand-mark">S</span> SEPAKAT</a>
        <h1>Create your account</h1>
        <p>Register your account and business to get started.</p>
        <form method="POST" action="{{ route('register.store') }}" class="auth-form register-form" enctype="multipart/form-data">
            @csrf
            <label class="form-field">
                <span>Full Name <b>*</b></span>
                <input type="text" name="user_name" value="{{ old('user_name') }}" required maxlength="100" autocomplete="name">
                @error('user_name')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Email <b>*</b></span>
                <input type="email" name="user_email" value="{{ old('user_email') }}" required maxlength="255" autocomplete="email">
                @error('user_email')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Register as <b>*</b></span>
                <select name="role" required>
                    <option value="" disabled @selected(! old('role'))>Choose Client or Vendor</option>
                    <option value="client" @selected(old('role') === 'client')>Client</option>
                    <option value="vendor" @selected(old('role') === 'vendor')>Vendor</option>
                </select>
                @error('role')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Password <b>*</b></span>
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
                @error('password')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Confirm Password <b>*</b></span>
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                @error('password_confirmation')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Business Full Name <b>*</b></span>
                <input type="text" name="business_name" value="{{ old('business_name') }}" required maxlength="150" autocomplete="organization">
                @error('business_name')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Business Category <b>*</b></span>
                <input type="text" name="business_category" value="{{ old('business_category') }}" required maxlength="100" autocomplete="off">
                @error('business_category')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>NIB (13 digits) <b>*</b></span>
                <input type="text" name="nib" value="{{ old('nib') }}" required minlength="13" maxlength="13" pattern="[0-9]{13}" inputmode="numeric" autocomplete="off">
                <small class="field-hint">Enter the 13-digit Nomor Induk Berusaha.</small>
                @error('nib')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field">
                <span>Upload Document NIB <b>*</b></span>
                <input class="file-input" type="file" name="nib_document" required accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                <small class="field-hint">PDF, JPG, or PNG. Maximum size 5 MB.</small>
                @error('nib_document')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="form-field form-field-full">
                <span>Business Address <b>*</b></span>
                <textarea name="business_address" rows="3" required maxlength="2000" autocomplete="street-address">{{ old('business_address') }}</textarea>
                @error('business_address')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <div class="register-submit form-field-full">
                <button class="primary-button" type="submit">Register</button>
            </div>
        </form>
        <p class="auth-switch">Already registered? <a href="{{ route('login') }}">Login</a></p>
    </main>
</body>
</html>
