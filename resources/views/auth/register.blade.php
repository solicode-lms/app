@extends('layouts.login')

@section('title', __('Inscription'))

@section('content')
<div class="aui-card overflow-hidden">
    <div class="border-b px-6 py-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <h1 class="text-base font-semibold" style="color: var(--aui-text);">{{ __('Créer un compte') }}</h1>
    </div>

    <div class="p-6">
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="aui-label">{{ __('Nom complet') }}</label>
                <input id="name"
                       type="text"
                       class="aui-input @error('name') is-invalid @enderror"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autocomplete="name"
                       autofocus>
                @error('name')
                    <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" role="alert"><strong>{{ $message }}</strong></p>
                @enderror
            </div>

            <div>
                <label for="email" class="aui-label">{{ __('Adresse e-mail') }}</label>
                <input id="email"
                       type="email"
                       class="aui-input @error('email') is-invalid @enderror"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="email">
                @error('email')
                    <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" role="alert"><strong>{{ $message }}</strong></p>
                @enderror
            </div>

            <div>
                <label for="password" class="aui-label">{{ __('Mot de passe') }}</label>
                <input id="password"
                       type="password"
                       class="aui-input @error('password') is-invalid @enderror"
                       name="password"
                       required
                       autocomplete="new-password">
                @error('password')
                    <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" role="alert"><strong>{{ $message }}</strong></p>
                @enderror
            </div>

            <div>
                <label for="password-confirm" class="aui-label">{{ __('Confirmer le mot de passe') }}</label>
                <input id="password-confirm"
                       type="password"
                       class="aui-input"
                       name="password_confirmation"
                       required
                       autocomplete="new-password">
            </div>

            <button type="submit" class="aui-btn aui-btn-primary w-full justify-center">
                <i class="fas fa-user-plus"></i>
                <span>{{ __('S\'inscrire') }}</span>
            </button>
        </form>
    </div>
</div>
@endsection
