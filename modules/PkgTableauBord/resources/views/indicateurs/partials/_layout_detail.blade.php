@extends('layouts.admin-tw')

@section('title', ($codeIndicateur ?? 'Indicateur') . ' — ' . ($pageTitle ?? 'Détail Indicateur'))

@section('content')
@php
    $etatDonnee = $detail['etat_donnee'] ?? 'DISPONIBLE';
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="flex flex-wrap items-center gap-2 text-lg font-semibold" style="color: var(--aui-text);">
                @if(empty($hideCodeBadge))
                    <span class="aui-badge aui-badge-brand">{{ $codeIndicateur ?? 'IND' }}</span>
                @endif
                <span>{{ $pageTitle ?? 'Détail de l\'indicateur' }}</span>
            </h1>
            @if(!empty($pageSubtitle))
                <p class="mt-0.5 text-xs" style="color: var(--aui-text-muted);">{{ $pageSubtitle }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($canToggleAnonymization))
                <form method="POST" action="{{ route('widgetUtilisateurs.toggleAnonymization') }}" class="inline-flex">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ !empty($isAnonymized) ? '0' : '1' }}">
                    <button type="submit"
                            class="aui-badge cursor-pointer transition {{ !empty($isAnonymized) ? 'aui-badge-warning' : 'aui-badge-neutral' }}"
                            title="{{ !empty($isAnonymized) ? __('Anonymisation active : cliquer pour afficher les identités') : __('Anonymisation désactivée : cliquer pour masquer les identités') }}">
                        <i class="fas {{ !empty($isAnonymized) ? 'fa-user-secret' : 'fa-eye' }} mr-1"></i>
                        {{ !empty($isAnonymized) ? __('Mode Chercheur Anonymisé : Activé') : __('Mode Chercheur Anonymisé : Désactivé') }}
                    </button>
                </form>
            @elseif(!empty($isAnonymized))
                <span class="aui-badge aui-badge-warning">
                    <i class="fas fa-user-secret mr-1"></i>{{ __('Mode Chercheur Anonymisé') }}
                </span>
            @endif
            <a href="{{ $dashboardUrl ?? route('widgetUtilisateurs.index') }}" class="aui-btn aui-btn-secondary aui-btn-sm">
                <i class="fas fa-arrow-left"></i>
                <span>{{ __('Retour Tableau de Bord') }}</span>
            </a>
            <button type="button" onclick="window.print()" class="aui-btn aui-btn-soft aui-btn-sm hidden md:inline-flex" title="{{ __('Imprimer') }}">
                <i class="fas fa-print"></i>
            </button>
        </div>
    </div>

    @include('PkgTableauBord::indicateurs.partials._filter_bar_v3')

    @if($etatDonnee !== 'DISPONIBLE')
        <x-ui.alert :tone="$etatDonnee === 'NON_CALCULABLE' ? 'warning' : 'info'">
            <div class="font-semibold">
                <i class="fas fa-info-circle mr-1.5"></i>
                {{ $etatDonnee === 'NON_CALCULABLE' ? __('Indicateur non calculable') : __('Aucun enregistrement disponible') }}
            </div>
            <p class="mt-1 text-xs opacity-90">
                {{ $detail['message_etat'] ?? __('Aucune donnée réelle disponible sur le périmètre sélectionné.') }}
            </p>
        </x-ui.alert>
    @else
        @yield('indicateur-content')
    @endif
</div>
@endsection
