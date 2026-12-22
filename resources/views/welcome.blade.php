<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · {{ config('nagar.municipality') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5">
        <span class="text-xl font-bold text-teal-700">{{ config('app.name') }}</span>
        <nav class="flex gap-2 text-sm">
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary">Go to dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn-secondary">Log in</a>
                <a href="{{ route('register') }}" class="btn-primary">Register</a>
            @endauth
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-12">
        <section class="max-w-2xl">
            <h1 class="text-4xl font-bold tracking-tight text-slate-900">Report civic problems to {{ config('nagar.municipality') }}</h1>
            <p class="mt-4 text-lg text-slate-600">
                Potholes, garbage, broken streetlights, blocked drains. Take a photo, mark the place,
                and follow your complaint until it is resolved.
            </p>
            <div class="mt-8 flex gap-3">
                <a href="{{ route('register') }}" class="btn-primary">Report a problem</a>
                <a href="{{ route('login') }}" class="btn-secondary">Track my complaints</a>
            </div>
        </section>

        <section class="mt-16 grid gap-4 md:grid-cols-3">
            <div class="card">
                <p class="text-sm font-semibold text-teal-700">1. Photo</p>
                <p class="mt-2 text-sm text-slate-600">Add a clear photo of the problem as evidence.</p>
            </div>
            <div class="card">
                <p class="text-sm font-semibold text-teal-700">2. Location</p>
                <p class="mt-2 text-sm text-slate-600">We read it from your photo or your phone, or you place a pin on the map.</p>
            </div>
            <div class="card">
                <p class="text-sm font-semibold text-teal-700">3. Track</p>
                <p class="mt-2 text-sm text-slate-600">See when your complaint is pending, in progress and resolved.</p>
            </div>
        </section>
    </main>
</body>
</html>