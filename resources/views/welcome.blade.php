@extends('layouts.public')

@section('title', __('pages.landing.title'))

@section('content')
    <section class="landing-hero">
        <div class="landing-copy">
            <span class="landing-eyebrow">{{ __('pages.landing.eyebrow') }}</span>
                <h1>{{ __('pages.landing.heading') }} <span>{{ __('pages.landing.highlight') }}</span></h1>
                <p>{{ __('pages.landing.description') }}</p>
            <div class="landing-actions">
                    <x-button href="{{ route('register') }}" variant="primary" size="lg">{{ __('pages.landing.create_account') }}</x-button>
                    <x-button href="{{ route('login') }}" variant="secondary" size="lg">{{ __('pages.landing.login') }}</x-button>
            </div>
                <div class="landing-trust-note"><span aria-hidden="true">✓</span> {{ __('pages.landing.trust') }}</div>
        </div>
        <div class="landing-visual" aria-hidden="true">
            <div class="landing-document-card">
                <div class="landing-document-top"><span class="brand-mark">S</span><span>SEPAKAT</span><x-status-badge status="active" /></div>
                <div class="landing-document-line landing-document-line--title"></div>
                <div class="landing-document-line"></div>
                <div class="landing-document-line landing-document-line--short"></div>
                <div class="landing-document-parties"><span></span><span></span></div>
                <div class="landing-document-total"><span>{{ __('pages.landing.contract_value') }}</span><strong>Rp 12.500.000</strong></div>
                <div class="landing-document-proof"><span aria-hidden="true">✓</span><span>{{ __('pages.landing.proof') }}</span></div>
            </div>
            <div class="landing-orbit landing-orbit--one"></div>
            <div class="landing-orbit landing-orbit--two"></div>
        </div>
    </section>

    <section class="landing-benefits" aria-label="{{ __('pages.landing.benefits') }}">
        <article class="landing-benefit">
            <span class="landing-benefit-icon" aria-hidden="true">01</span>
            <h2>{{ __('pages.landing.contract_management') }}</h2>
            <p>{{ __('pages.landing.contract_management_description') }}</p>
        </article>
        <article class="landing-benefit">
            <span class="landing-benefit-icon" aria-hidden="true">02</span>
            <h2>{{ __('pages.landing.payment_tracking') }}</h2>
            <p>{{ __('pages.landing.payment_tracking_description') }}</p>
        </article>
        <article class="landing-benefit">
            <span class="landing-benefit-icon" aria-hidden="true">03</span>
            <h2>{{ __('pages.landing.integrity') }}</h2>
            <p>{{ __('pages.landing.integrity_description') }}</p>
        </article>
    </section>
@endsection
