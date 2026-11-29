@extends('layouts.public')

@section('title', __('pages.errors.403_title'))

@section('content')
    <section class="auth-card error-card">
        <p class="error-code">403</p>
        <h1>{{ __('pages.errors.403_heading') }}</h1>
        <p>{{ __('pages.errors.403_message') }}</p>
        <x-button href="{{ route('login') }}" variant="primary">{{ __('pages.errors.home') }}</x-button>
    </section>
@endsection
