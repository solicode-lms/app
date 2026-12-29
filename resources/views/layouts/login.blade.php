<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="indigo">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Connexion')) — Soli LMS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    {{-- Anti-flash : applique immédiatement le thème ActiveUI sauvegardé --}}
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

<body x-data class="min-h-screen antialiased" style="background-color: var(--aui-bg); color: var(--aui-text);">
    <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10">
        {{-- Sélecteur discret des 2 thèmes ActiveUI --}}
        <div class="fixed right-4 top-4 z-20 inline-flex items-center rounded-lg border p-0.5"
             style="background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-xs);"
             role="group"
             aria-label="{{ __('Choisir le thème') }}">
            <template x-for="item in $store.activeUi.themes" :key="item.id">
                <button type="button"
                        @click="$store.activeUi.setTheme(item.id)"
                        class="inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-xs font-medium transition"
                        :style="$store.activeUi.theme === item.id
                            ? { backgroundColor: 'var(--aui-brand-soft)', color: 'var(--aui-brand)', borderColor: 'var(--aui-border-strong)' }
                            : { borderColor: 'transparent', color: 'var(--aui-text-secondary)' }"
                        :title="`Thème ${item.label}`">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full border"
                          :style="{
                              backgroundColor: item.swatch,
                              borderColor: $store.activeUi.theme === 'dark' ? 'rgba(255, 255, 255, 0.45)' : 'rgba(15, 23, 42, 0.22)'
                          }"></span>
                    <span class="hidden sm:inline" x-text="item.label"></span>
                </button>
            </template>
        </div>

        {{-- Conteneur principal centré --}}
        <div class="w-full max-w-md space-y-6">
            {{-- En-tête de marque Soli LMS (Instance Active LMS) --}}
            <div class="text-center">
                <a href="{{ app('router')->has('public.home') ? route('public.home') : url('/accueil') }}"
                   class="inline-flex flex-col items-center gap-2">
                    <span class="inline-flex items-center gap-2.5">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm ring-1 ring-black/5">
                            <img src="{{ asset('images/logo.png') }}"
                                 alt="Soli LMS"
                                 class="h-full w-full object-contain">
                        </span>
                        <span class="text-2xl font-bold tracking-tight" style="color: var(--aui-text);">
                            <span>Soli</span><span style="color: var(--aui-brand);"> LMS</span>
                        </span>
                    </span>
                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium"
                          style="background-color: var(--aui-brand-soft); color: var(--aui-brand); border-color: var(--aui-brand-border);">
                        Instance Active LMS
                    </span>
                </a>
            </div>

            {{-- Carte d'authentification --}}
            @yield('content')

            {{-- Pied discret --}}
            <p class="text-center text-xs" style="color: var(--aui-text-muted);">
                Soli LMS — Propulsé par Active LMS
            </p>
        </div>
    </div>
</body>

</html>
