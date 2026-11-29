@extends('layouts.public')

@section('title', __('pages.errors.404_title'))

@section('content')
    <section class="auth-card error-card">
        <p class="error-code">404</p>
        <h1>{{ __('pages.errors.404_heading') }}</h1>
        <p>{{ __('pages.errors.404_message') }}</p>
        <x-button href="{{ route('login') }}" variant="primary">{{ __('pages.errors.home') }}</x-button>
    </section>
@endsection
