@extends('layouts.login')

@section('title', __('Vérification e-mail'))

@section('content')
<div class="aui-card overflow-hidden">
    <div class="border-b px-6 py-4" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
        <h1 class="text-base font-semibold" style="color: var(--aui-text);">{{ __('Vérifiez votre adresse e-mail') }}</h1>
    </div>

    <div class="space-y-4 p-6 text-xs leading-relaxed" style="color: var(--aui-text-secondary);">
        @if (session('resent'))
            <div class="rounded-lg border px-3.5 py-2.5"
                 style="background-color: var(--aui-status-success-bg); border-color: var(--aui-status-success-border); color: var(--aui-status-success-text);"
                 role="alert">
                {{ __('Un nouveau lien de vérification a été envoyé à votre adresse e-mail.') }}
            </div>
        @endif

        <p>{{ __('Avant de continuer, veuillez consulter votre boîte de réception pour le lien de vérification.') }}</p>

        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <button type="submit" class="aui-btn aui-btn-primary w-full justify-center">
                <i class="fas fa-paper-plane"></i>
                <span>{{ __('Renvoyer l\'e-mail de vérification') }}</span>
            </button>
        </form>
    </div>
</div>
@endsection
