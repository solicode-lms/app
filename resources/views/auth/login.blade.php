@extends('layouts.login')

@section('title', __('Connexion'))

@section('content')
<div class="aui-card overflow-hidden">
    <div class="border-b px-6 py-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <h1 class="text-base font-semibold" style="color: var(--aui-text);">{{ __('Connexion') }}</h1>
        <p class="mt-0.5 text-xs" style="color: var(--aui-text-muted);">
            {{ __('Connectez-vous pour accéder à votre espace de formation.') }}
        </p>
    </div>

    <div class="p-6">
        @if (session('status'))
            <div class="mb-4 rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-success-bg); border-color: var(--aui-status-success-border); color: var(--aui-status-success-text);"
                 role="alert">
                <i class="fas fa-check-circle mr-1.5"></i>{{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="aui-label">{{ __('Adresse e-mail') }}</label>
                <div class="relative flex items-center">
                    <span class="pointer-events-none absolute left-3 text-xs" style="color: var(--aui-text-muted);">
                        <i class="fas fa-envelope"></i>
                    </span>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autocomplete="email"
                           autofocus
                           placeholder="nom@exemple.ma"
                           class="aui-input pl-9 @error('email') is-invalid @enderror">
                </div>
                @error('email')
                    <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" role="alert">
                        <strong>{{ $message }}</strong>
                    </p>
                @enderror
            </div>

            <div x-data="{ showPassword: false }">
                <label for="password" class="aui-label">{{ __('Mot de passe') }}</label>
                <div class="relative flex items-center">
                    <span class="pointer-events-none absolute left-3 text-xs" style="color: var(--aui-text-muted);">
                        <i class="fas fa-lock"></i>
                    </span>
                    <input id="password"
                           :type="showPassword ? 'text' : 'password'"
                           name="password"
                           required
                           autocomplete="current-password"
                           placeholder="{{ __('Mot de passe') }}"
                           class="aui-input pl-9 pr-9 @error('password') is-invalid @enderror">
                    <button type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-2.5 flex h-6 w-6 items-center justify-center rounded text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                            style="color: var(--aui-text-muted);"
                            :title="showPassword ? '{{ __('Masquer') }}' : '{{ __('Afficher') }}'">
                        <i class="fas" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" role="alert">
                        <strong>{{ $message }}</strong>
                    </p>
                @enderror
            </div>

            <div class="flex items-center justify-between gap-2 pt-1">
                <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-xs" style="color: var(--aui-text-secondary);">
                    <input type="checkbox"
                           class="aui-checkbox"
                           name="remember"
                           id="remember"
                           {{ old('remember') ? 'checked' : '' }}>
                    <span>{{ __('Se souvenir de moi') }}</span>
                </label>
            </div>

            <button type="submit" class="aui-btn aui-btn-primary w-full justify-center">
                <i class="fas fa-sign-in-alt"></i>
                <span>{{ __('Se connecter') }}</span>
            </button>
        </form>
    </div>
</div>
@endsection
