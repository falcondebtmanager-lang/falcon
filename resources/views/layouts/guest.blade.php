<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-soft">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') &middot; {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/falcon-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full flex-col bg-soft text-ink antialiased">
    <header class="border-b-4 border-gold bg-brand-600">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-4">
            <img src="{{ asset('images/falcon-logo.png') }}" alt="Falcon Debt Managers" class="h-14 w-auto">
            <div class="leading-tight text-white">
                <div class="font-serif text-lg font-bold">Falcon Portal</div>
                <div class="text-xs text-brand-100">Debt recovery operations</div>
            </div>
            <div class="ml-auto hidden text-right text-xs text-brand-100 sm:block">
                <div class="font-semibold text-white">Falcon Debt Managers</div>
                <div>Bailiffs &amp; Auctioneers Limited</div>
            </div>
        </div>
    </header>

    <main class="flex flex-1 items-center justify-center px-4 py-10">
        <div class="w-full max-w-md overflow-hidden rounded-sm border border-line bg-white shadow-sm">
            <div class="h-1 bg-gold"></div>
            <div class="p-6">
                @include('partials.flash')
                @yield('content')
            </div>
        </div>
    </main>

    <footer class="border-t-4 border-gold bg-brand-800 py-4 text-center text-xs text-brand-100">
        &copy; {{ date('Y') }} Falcon Debt Managers, Bailiffs &amp; Auctioneers Limited &middot; Lusaka, Zambia
    </footer>
</body>
</html>
