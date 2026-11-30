<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Find farm equipment and services with AgriHub.">
    <title>{{ config('app.name', 'AgriHub') }} | Farm equipment made accessible</title>
    <link rel="icon" type="image/png" href="{{ asset('images/agrihub/agrihub-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-home.css') }}">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}" aria-label="AgriHub home">
            <img src="{{ asset('images/agrihub/agrihub-logo.png') }}" alt="">
            <span>AgriHub</span>
        </a>
        <nav class="site-nav" aria-label="Main navigation">
            <a href="{{ auth()->check() ? '#equipment' : route('login') }}">Equipment</a>
            <a href="#how-it-works">How it works</a>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-copy">
                <p class="eyebrow"><span aria-hidden="true">✦</span> Tools for growing communities</p>
                <h1>Good equipment.<br><span>Better harvests.</span></h1>
                <p class="hero-description">
                    Discover farm machinery and services in one place, and find the support you need for every season.
                </p>
                <div class="hero-actions">
                    <a class="button button-primary" href="{{ auth()->check() ? '#equipment' : route('login') }}">Explore equipment <span aria-hidden="true">→</span></a>
                    <a class="text-link" href="#how-it-works">See how AgriHub works</a>
                </div>
                <div class="hero-note">
                    <span class="note-icon" aria-hidden="true">⌂</span>
                    <p>Connecting farmers and local equipment providers</p>
                </div>
            </div>
            <div class="hero-art">
                <div class="hero-image-frame">
                    <img src="{{ asset('images/agrihub/Utility Tractor.jpeg') }}" alt="Utility tractor ready for farm work">
                </div>
                <div class="hero-sticker" aria-hidden="true">
                    <img src="{{ asset('images/agrihub/agrihub-logo.png') }}" alt="">
                    <span>Grow together</span>
                </div>
                <span class="hero-sun" aria-hidden="true"></span>
            </div>
        </section>

        <section class="equipment-section" id="equipment">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Explore the marketplace</p>
                    <h2>Find the right tools for your field</h2>
                </div>
                <p>Browse machinery for field preparation, crop care, and harvest.</p>
            </div>
            @auth
                <div class="equipment-grid">
                    @foreach ($equipment as $item)
                        <article class="equipment-card">
                            <div class="equipment-image">
                                @if ($item->image)
                                    <img src="{{ asset('images/agrihub/'.$item->image) }}" alt="{{ $item->name }}">
                                @endif
                            </div>
                            <div class="equipment-info">
                                <p>{{ $item->category }}</p>
                                <h3>{{ $item->name }}</h3>
                            </div>
                        </article>
                    @endforeach
                    @if ($equipment->isEmpty())
                        <p>Equipment listings will appear here as local providers add them.</p>
                    @endif
                </div>
            @else
                <div class="hero-actions">
                    <p>Log in or sign up to browse available equipment.</p>
                    <a class="button button-primary" href="{{ route('login') }}">Log in</a>
                    <a class="text-link" href="{{ route('register') }}">Sign up</a>
                </div>
            @endauth
        </section>

        <section class="how-section" id="how-it-works">
            <div class="how-mark" aria-hidden="true">01</div>
            <div>
                <p class="eyebrow">A simpler way to get started</p>
                <h2>Everything starts with a connection.</h2>
                <p>
                    AgriHub brings farmers and equipment providers together. Create a listing, request a booking,
                    and contact providers directly through the marketplace.
                </p>
            </div>
            @auth
                <form method="POST" action="{{ route('logout.browse') }}">
                    @csrf
                    <button class="button button-light" type="submit">Browse equipment <span aria-hidden="true">→</span></button>
                </form>
            @else
                <a class="button button-light" href="{{ route('login') }}">Browse equipment <span aria-hidden="true">→</span></a>
            @endauth
        </section>
    </main>

    <footer class="site-footer">
        <a class="brand brand-footer" href="{{ route('home') }}">
            <img src="{{ asset('images/agrihub/agrihub-logo.png') }}" alt="">
            <span>AgriHub</span>
        </a>
        <p>Growing stronger farms, together.</p>
    </footer>
</body>
</html>
