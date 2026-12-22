@props(['title' => null])
@php
    $user = auth()->user();
    // [route name, label, active pattern, admin only?]
    $links = $user->isMunicipal()
        ? [
            ['admin.dashboard', 'Dashboard', 'admin.dashboard', false],
            ['admin.complaints.index', 'Complaints', 'admin.complaints.*', false],
            ['admin.map', 'Map', 'admin.map', false],
            ['admin.duplicates.index', 'Duplicates', 'admin.duplicates.*', true],
            ['admin.categories.index', 'Categories', 'admin.categories.*', true],
            ['admin.users.index', 'Users', 'admin.users.*', true],
        ]
        : [
            ['citizen.complaints.index', 'My complaints', 'citizen.complaints.index', false],
            ['citizen.complaints.create', 'New complaint', 'citizen.complaints.create', false],
        ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <nav class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="text-lg font-bold text-teal-700">{{ config('app.name') }}</a>

            <div class="flex flex-wrap items-center gap-1 text-sm">
                @foreach ($links as [$routeName, $label, $activePattern, $adminOnly])
                    @continue(! Route::has($routeName) || ($adminOnly && ! $user->isAdmin()))
                    <a href="{{ route($routeName) }}"
                       @class(['nav-link', 'nav-link-active' => request()->routeIs($activePattern)])>{{ $label }}</a>
                @endforeach

                <a href="{{ route('profile.edit') }}"
                   @class(['nav-link', 'nav-link-active' => request()->routeIs('profile.edit')])>
                    {{ $user->name }} <span class="text-xs text-slate-400">({{ $user->role->label() }})</span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-link">Log out</button>
                </form>
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        <x-flash />
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-6xl px-4 py-8 text-xs text-slate-400">
        {{ config('nagar.municipality') }} · {{ config('app.name') }}
    </footer>

    @stack('scripts')
</body>
</html>