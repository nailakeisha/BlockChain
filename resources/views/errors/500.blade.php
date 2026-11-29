@extends('layouts.public')

@section('title', __('pages.errors.500_title'))

@section('content')
    <section class="auth-card error-card">
        <p class="error-code">500</p>
        <h1>{{ __('pages.errors.500_heading') }}</h1>
        <p>{{ __('pages.errors.500_message') }}</p>
        <x-button href="{{ route('login') }}" variant="primary">{{ __('pages.errors.home') }}</x-button>
    </section>
@endsection
