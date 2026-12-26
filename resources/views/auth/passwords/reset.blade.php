@extends('layouts.login')

@section('title', __('Nouveau mot de passe'))

@section('content')
<div class="aui-card overflow-hidden">
    <div class="border-b px-6 py-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <h1 class="text-base font-semibold" style="color: var(--aui-text);">{{ __('Définir un nouveau mot de passe') }}</h1>
    </div>

    <div class="p-6">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="aui-label">{{ __('Adresse e-mail') }}</label>
                <input id="email"
                       type="email"
                       class="aui-input @error('email') is-invalid @enderror"
                       name="email"
                       value="{{ $email ?? old('email') }}"
                       required
                       autocomplete="email"
                       autofocus>
                @error('email')
                    <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" role="alert"><strong>{{ $message }}</strong></p>
                @enderror
            </div>

            <div>
                <label for="password" class="aui-label">{{ __('Nouveau mot de passe') }}</label>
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
                <i class="fas fa-key"></i>
                <span>{{ __('Réinitialiser le mot de passe') }}</span>
            </button>
        </form>
    </div>
</div>
@endsection
