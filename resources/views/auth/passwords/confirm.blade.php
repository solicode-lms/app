@extends('layouts.login')

@section('title', __('Confirmation du mot de passe'))

@section('content')
<div class="aui-card overflow-hidden">
    <div class="border-b px-6 py-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <h1 class="text-base font-semibold" style="color: var(--aui-text);">{{ __('Confirmez votre mot de passe') }}</h1>
        <p class="mt-0.5 text-xs" style="color: var(--aui-text-muted);">{{ __('Veuillez confirmer votre mot de passe avant de continuer.') }}</p>
    </div>

    <div class="p-6">
        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
            @csrf

            <div>
                <label for="password" class="aui-label">{{ __('Mot de passe') }}</label>
                <input id="password"
                       type="password"
                       class="aui-input @error('password') is-invalid @enderror"
                       name="password"
                       required
                       autocomplete="current-password">
                @error('password')
                    <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" role="alert"><strong>{{ $message }}</strong></p>
                @enderror
            </div>

            <button type="submit" class="aui-btn aui-btn-primary w-full justify-center">
                <i class="fas fa-check"></i>
                <span>{{ __('Confirmer le mot de passe') }}</span>
            </button>

            @if (Route::has('password.request'))
                <div class="text-center">
                    <a class="text-xs hover:underline" style="color: var(--aui-brand);" href="{{ route('password.request') }}">
                        {{ __('Mot de passe oublié ?') }}
                    </a>
                </div>
            @endif
        </form>
    </div>
</div>
@endsection
