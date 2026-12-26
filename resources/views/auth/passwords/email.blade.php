@extends('layouts.login')

@section('title', __('Réinitialisation du mot de passe'))

@section('content')
<div class="aui-card overflow-hidden">
    <div class="border-b px-6 py-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <h1 class="text-base font-semibold" style="color: var(--aui-text);">{{ __('Réinitialiser le mot de passe') }}</h1>
    </div>

    <div class="space-y-4 p-6">
        @if (session('status'))
            <div class="rounded-lg border px-3.5 py-2.5 text-xs"
                 style="background-color: var(--aui-status-success-bg); border-color: var(--aui-status-success-border); color: var(--aui-status-success-text);"
                 role="alert">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="aui-label">{{ __('Adresse e-mail') }}</label>
                <input id="email"
                       type="email"
                       class="aui-input @error('email') is-invalid @enderror"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="email"
                       autofocus>
                @error('email')
                    <p class="mt-1 text-xs" style="color: var(--aui-status-danger-text);" role="alert"><strong>{{ $message }}</strong></p>
                @enderror
            </div>

            <button type="submit" class="aui-btn aui-btn-primary w-full justify-center">
                <i class="fas fa-envelope"></i>
                <span>{{ __('Envoyer le lien de réinitialisation') }}</span>
            </button>
        </form>
    </div>
</div>
@endsection
