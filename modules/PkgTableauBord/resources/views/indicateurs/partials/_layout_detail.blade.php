@extends('layouts.admin-v3')

@section('title', ($codeIndicateur ?? 'Indicateur') . ' — ' . ($pageTitle ?? 'Détail Indicateur'))

@section('content')
@php
    $etatDonnee = $detail['etat_donnee'] ?? 'DISPONIBLE';
@endphp

<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-8">
                <h1 class="mb-1">
                    <span class="badge badge-primary mr-2">{{ $codeIndicateur ?? 'IND' }}</span>
                    {{ $pageTitle ?? 'Détail de l\'indicateur' }}
                </h1>
                @if(!empty($pageSubtitle))
                    <p class="text-muted small mb-0">{{ $pageSubtitle }}</p>
                @endif
            </div>
            <div class="col-sm-4 text-sm-right mt-2 mt-sm-0">
                @if(!empty($isAnonymized))
                    <span class="badge badge-warning mr-1 py-1 px-2">
                        <i class="fas fa-user-secret mr-1"></i>{{ __('Mode Chercheur Anonymisé') }}
                    </span>
                @endif
                <a href="{{ $dashboardUrl ?? route('widgetUtilisateurs.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left mr-1"></i>{{ __('Retour Tableau de Bord') }}
                </a>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-info ml-1 d-none d-md-inline-block">
                    <i class="fas fa-print"></i>
                </button>
            </div>
        </div>
    </div>
</section>

<section class="content">
    <div class="container-fluid">
        @include('PkgTableauBord::indicateurs.partials._filter_bar_v3')

        @if($etatDonnee !== 'DISPONIBLE')
            <div class="callout {{ $etatDonnee === 'NON_CALCULABLE' ? 'callout-warning' : 'callout-info' }}">
                <h5 class="mb-1">
                    <i class="fas fa-info-circle mr-1"></i>
                    {{ $etatDonnee === 'NON_CALCULABLE' ? __('Indicateur non calculable') : __('Aucun enregistrement disponible') }}
                </h5>
                <p class="mb-0 text-muted">
                    {{ $detail['message_etat'] ?? __('Aucune donnée réelle disponible sur le périmètre sélectionné.') }}
                </p>
            </div>
        @else
            @yield('indicateur-content')
        @endif

        @include('PkgTableauBord::indicateurs.partials._snapshots_history')
    </div>
</section>
@endsection
