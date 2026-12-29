<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="indigo" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Soli LMS — Instance Active LMS · Solicode Tanger')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    {{-- Anti-flash : applique immédiatement le thème sauvegardé --}}
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('activeui-theme');
                if (saved === 'vscode-dark') saved = 'dark';
                if (saved === 'indigo' || saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/admin-tw.css', 'resources/js/admin-tw.js'])
</head>

<body x-data class="min-h-screen flex flex-col antialiased"
      style="background-color: var(--aui-bg); color: var(--aui-text);">

    {{-- Header sticky --}}
    <header class="sticky top-0 z-30 border-b backdrop-blur-md"
            style="background-color: color-mix(in srgb, var(--aui-surface) 92%, transparent); border-color: var(--aui-border);">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2.5 sm:px-6 lg:px-8">
            {{-- Identité Soli LMS / Instance Active LMS --}}
            <a href="{{ app('router')->has('public.home') ? route('public.home') : url('/accueil') }}" class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white p-1 shadow-sm ring-1 ring-black/5">
                    <img src="{{ asset('images/logo.png') }}"
                         alt="Soli LMS"
                         class="h-full w-full object-contain">
                </span>
                <span class="flex flex-wrap items-center gap-2">
                    <span class="text-lg font-bold tracking-tight" style="color: var(--aui-text);">
                        Soli<span style="color: var(--aui-brand);"> LMS</span>
                    </span>
                    <span class="hidden rounded-full border px-2.5 py-0.5 text-[11px] font-medium sm:inline-flex"
                          style="background-color: var(--aui-brand-soft); color: var(--aui-brand); border-color: var(--aui-brand-border);">
                        Instance Active LMS
                    </span>
                </span>
            </a>

            {{-- Navigation principale (3 liens) --}}
            <nav class="hidden items-center gap-6 text-sm font-medium md:flex" aria-label="Navigation principale">
                <a href="#solicode"
                   class="transition hover:opacity-80"
                   style="color: var(--aui-text-secondary);">
                    Solicode Tanger
                </a>
                <a href="#phases"
                   class="transition hover:opacity-80"
                   style="color: var(--aui-text-secondary);">
                    Notre méthode
                </a>
                <a href="#pourquoi-active-lms"
                   class="transition hover:opacity-80"
                   style="color: var(--aui-text-secondary);">
                    Pourquoi Active LMS
                </a>
            </nav>

            {{-- Sélecteur de thème + CTA connexion --}}
            <div class="flex items-center gap-2.5">
                <div class="inline-flex items-center rounded-lg border p-0.5"
                     style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);"
                     role="group"
                     aria-label="{{ __('Choisir le thème') }}">
                    <template x-for="item in $store.activeUi.themes" :key="item.id">
                        <button type="button"
                                @click="$store.activeUi.setTheme(item.id)"
                                class="inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-xs font-medium transition"
                                :style="$store.activeUi.theme === item.id
                                    ? { backgroundColor: 'var(--aui-surface)', color: 'var(--aui-brand)', borderColor: 'var(--aui-border-strong)', boxShadow: 'var(--aui-shadow-xs)' }
                                    : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                                :title="`Thème ${item.label}`">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full border"
                                  :style="{
                                      backgroundColor: item.swatch,
                                      borderColor: $store.activeUi.theme === 'dark' ? 'rgba(255, 255, 255, 0.45)' : 'rgba(15, 23, 42, 0.22)'
                                  }"></span>
                            <span class="hidden lg:inline" x-text="item.label"></span>
                        </button>
                    </template>
                </div>

                @auth
                    <a href="{{ url('/admin') }}" class="aui-btn aui-btn-primary aui-btn-sm">
                        <i class="fas fa-th-large text-xs"></i>
                        <span>Mon espace</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="aui-btn aui-btn-primary aui-btn-sm">
                        <i class="fas fa-sign-in-alt text-xs"></i>
                        <span>Se connecter</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Contenu principal --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer public --}}
    <footer class="border-t"
            style="background-color: var(--aui-surface); border-color: var(--aui-border); color: var(--aui-text-muted);">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-6 text-xs sm:flex-row sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                <strong style="color: var(--aui-text-secondary);">Soli LMS</strong>
                <span>—</span>
                <span>Instance Active LMS · Solicode Tanger</span>
            </div>
            <p>© 2024-{{ date('Y') }} Active LMS</p>
        </div>
    </footer>
</body>

</html>
