<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-soft">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') &middot; {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/falcon-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-soft text-ink antialiased">
    @php($user = auth()->user())
    @php($unreadNotifications = $user->unreadNotificationCount())
    @php($isImpersonating = session()->has('impersonator_id'))

    <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-brand-900/50 lg:hidden"></div>

    <aside id="sidebar"
           class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-brand-600 transition-transform duration-200 lg:translate-x-0">
        <div class="flex items-center gap-3 border-b border-white/10 px-4 py-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/falcon-logo.png') }}" alt="Falcon Debt Managers" class="h-11 w-auto">
                <span class="leading-tight text-white">
                    <span class="block font-serif text-base font-bold">Falcon Portal</span>
                    <span class="block text-[11px] text-brand-100">Debt recovery operations</span>
                </span>
            </a>
            <button id="sidebar-close" type="button" class="ml-auto rounded-sm p-1 text-brand-100 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Close menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm font-semibold text-brand-100">
            <form method="GET" action="{{ route('search.index') }}" class="mb-3">
                <label for="global-search" class="sr-only">Search</label>
                <input id="global-search" name="q" value="{{ request('q') }}" placeholder="Search cases, tasks..."
                       class="w-full rounded-sm border border-white/20 bg-white/10 px-3 py-2 text-sm text-white placeholder:text-brand-200 focus:border-gold focus:outline-none">
            </form>

            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('dashboard') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg>
                Dashboard
            </a>

            @if ($user->isFalcon())
                <a href="{{ route('cases.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('cases.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                    Cases
                </a>
            @else
                <a href="{{ route('beneficiaries.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('beneficiaries.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1a4 4 0 00-4-4H7a4 4 0 00-4 4v1M9.5 10a3 3 0 100-6 3 3 0 000 6zM21 19v-1a4 4 0 00-3-3.87M16.5 4.13a4 4 0 010 7.75"/></svg>
                    Beneficiaries
                </a>
                <a href="{{ route('beneficiaries.categories.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('beneficiaries.categories.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h7v7H4zM13 5h7v7h-7zM4 14h7v5H4zM13 14h7v5h-7z"/></svg>
                    Categories
                </a>
            @endif

            @can('manage-tasks')
                <a href="{{ route('tasks.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('tasks.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6h11M9 12h11M9 18h11M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2"/></svg>
                    Tasks
                </a>
            @endcan

            @can('manage-field')
                <a href="{{ route('visits.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('visits.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11zM12 8a2 2 0 100 4 2 2 0 000-4z"/></svg>
                    Field visits
                </a>
            @endcan

            @can('manage-assets')
                <a href="{{ route('assets.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('assets.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4 8 4 8-4zM4 7v10l8 4 8-4V7M12 11v10"/></svg>
                    Assets
                </a>

                <a href="{{ route('auctions.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('auctions.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/></svg>
                    Auctions
                </a>
            @endcan

            @can('view-reports')
                <a href="{{ route('reports.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('reports.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20V4M4 20h16M8 16v-5M12 16V7M16 16v-3M20 16V9"/></svg>
                    Reports
                </a>
            @endcan

            @can('manage-communications')
                <a href="{{ route('templates.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('templates.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5M21 12a8 8 0 01-8 8H7l-4 3V10a8 8 0 018-8h2a8 8 0 018 8z"/></svg>
                    Templates
                </a>
            @endcan

            @can('manage-clients')
                <a href="{{ route('clients.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('clients.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 21V5a2 2 0 012-2h6a2 2 0 012 2v16M14 9h4a2 2 0 012 2v10M8 7h2M8 11h2M8 15h2M17 13h1M17 17h1"/></svg>
                    Clients
                </a>
            @endcan

            @can('manage-users')
                <a href="{{ route('users.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('users.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1a4 4 0 00-4-4H7a4 4 0 00-4 4v1M9.5 10a3 3 0 100-6 3 3 0 000 6zM21 19v-1a4 4 0 00-3-3.87M16.5 4.13a4 4 0 010 7.75"/></svg>
                    Users
                </a>

                <a href="{{ route('invitations.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('invitations.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6M4 5h16a1 1 0 011 1v12a1 1 0 01-1 1H4a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
                    Invitations
                </a>
            @endcan

            @can('view-audit')
                <a href="{{ route('audit.index') }}"
                   class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('audit.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5h6M9 5a2 2 0 00-2 2v0H6a1 1 0 00-1 1v11a1 1 0 001 1h12a1 1 0 001-1V8a1 1 0 00-1-1h-1v0a2 2 0 00-2-2M9 5v2h6V5M9 12h6M9 16h4"/></svg>
                    Audit log
                </a>
            @endcan

            <a href="{{ route('notifications.index') }}"
               class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('notifications.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0"/></svg>
                Notifications
                @if ($unreadNotifications > 0)
                    <span class="ml-auto rounded-full bg-gold px-2 py-0.5 text-[10px] font-bold text-brand-900">{{ $unreadNotifications }}</span>
                @endif
            </a>

            <a href="{{ route('settings.index') }}"
               class="flex items-center gap-3 border-l-2 px-3 py-2 {{ request()->routeIs('settings.*') ? 'border-gold bg-white/10 text-gold' : 'border-transparent hover:bg-white/5 hover:text-white' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.9l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.9-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1-1.6 1.7 1.7 0 00-1.9.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.9 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1a1.7 1.7 0 001.5-1 1.7 1.7 0 00-.3-1.9l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.9.3H10a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.9-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.9V10a1.7 1.7 0 001.5 1h.1a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z"/></svg>
                Settings
            </a>
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="mb-3 min-w-0">
                <div class="truncate text-sm font-semibold text-white">{{ $user->name }}</div>
                <div class="truncate text-xs text-brand-100">
                    {{ $user->role->label() }}
                    @if ($user->client)
                        &middot; {{ $user->client->name }}
                    @endif
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full rounded-sm border border-white/40 px-3 py-1.5 text-sm font-semibold text-white hover:bg-white/10">
                    Sign out
                </button>
            </form>
            <p class="mt-3 text-[10px] leading-snug text-brand-200">
                &copy; {{ date('Y') }} Falcon Debt Managers, Bailiffs &amp; Auctioneers Ltd
            </p>
        </div>
    </aside>

    <div class="lg:pl-64">
        @if ($isImpersonating)
            <div class="flex flex-wrap items-center justify-between gap-2 bg-gold px-4 py-2 text-sm font-semibold text-brand-900">
                <span>You are impersonating {{ $user->name }} ({{ $user->role->label() }}).</span>
                <form method="POST" action="{{ route('impersonation.stop') }}">
                    @csrf
                    <button class="rounded-sm border border-brand-900 px-3 py-1 text-xs font-bold hover:bg-brand-900 hover:text-white">Return to my account</button>
                </form>
            </div>
        @endif

        <div class="sticky top-0 z-20 flex items-center gap-3 border-b-4 border-gold bg-brand-600 px-4 py-3 lg:hidden">
            <button id="sidebar-open" type="button" class="rounded-sm border border-white/40 p-1.5 text-white hover:bg-white/10" aria-label="Open menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="font-serif text-sm font-bold text-white">Falcon Portal</span>
            <img src="{{ asset('images/falcon-logo.png') }}" alt="" class="ml-auto h-8 w-auto">
        </div>

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="border-t border-line">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-5 text-xs text-muted sm:px-6 lg:px-8">
                <span>&copy; {{ date('Y') }} Falcon Debt Managers, Bailiffs &amp; Auctioneers Limited</span>
                <span>Lusaka, Zambia</span>
            </div>
        </footer>
    </div>

    <script>
        (function () {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const openBtn = document.getElementById('sidebar-open');
            const closeBtn = document.getElementById('sidebar-close');

            if (!sidebar || !overlay || !openBtn) return;

            const open = () => {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            };

            const close = () => {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            };

            openBtn.addEventListener('click', open);
            closeBtn?.addEventListener('click', close);
            overlay.addEventListener('click', close);

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') close();
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
