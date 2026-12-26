@extends('layouts.admin-tw')
@section('title', $itemEmploiTemp->titre ?? __('PkgAbsences::emploiTemp.singular'))

@section('content')
@php
    $emploiTempServiceShow = app(\Modules\PkgAbsences\Services\EmploiTempService::class);
    $autoActive = $emploiTempServiceShow->estGestionAutomatiqueActive($itemEmploiTemp);
    $debutLabel = $itemEmploiTemp->date_debut ? \Carbon\Carbon::parse($itemEmploiTemp->date_debut)->format('d/m/Y') : '—';
    $finLabel = $itemEmploiTemp->date_fin ? \Carbon\Carbon::parse($itemEmploiTemp->date_fin)->format('d/m/Y') : '—';
    $contextKeyShow = 'emploiTemp.show_' . $itemEmploiTemp->id;
@endphp

<div id="emploiTemp-crud-show" data-emploi-temp-id="{{ $itemEmploiTemp->id }}" class="space-y-4">
    <x-ui.crud-header
        id="emploiTemp-show-header"
        icon="fas fa-calendar-alt"
        title="{{ $itemEmploiTemp->titre }}"
        :breadcrumbs="[
            ['label' => __('PkgAbsences::PkgAbsences.name'), 'url' => route('emploiTemps.index')],
            ['label' => __('PkgAbsences::emploiTemp.plural'), 'url' => route('emploiTemps.index')],
            ['label' => $itemEmploiTemp->titre]
        ]"
    />

    <div class="aui-card">
        <div class="p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-1">
                    <h2 class="text-base font-semibold" style="color: var(--aui-text);">{{ $itemEmploiTemp->titre }}</h2>
                    <div class="flex flex-wrap items-center gap-3 text-xs" style="color: var(--aui-text-muted);">
                        <span class="aui-tabular"><i class="far fa-calendar-alt mr-1"></i>{{ __('Du') }} {{ $debutLabel }} {{ __('au') }} {{ $finLabel }}</span>
                        @if($itemEmploiTemp->formateur)
                            <span><i class="fas fa-chalkboard-teacher mr-1"></i>{{ $itemEmploiTemp->formateur }}</span>
                        @endif
                        @if($itemEmploiTemp->anneeFormation)
                            <span><i class="fas fa-graduation-cap mr-1"></i>{{ $itemEmploiTemp->anneeFormation }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="aui-badge aui-badge-neutral">
                        <span class="inline-block w-2 h-2 rounded-full"
                              style="background-color: {{ $itemEmploiTemp->est_actif ? 'var(--aui-status-success-text)' : 'var(--aui-text-muted)' }};"></span>
                        <span>{{ $itemEmploiTemp->est_actif ? __('Actif') : __('Inactif') }}</span>
                    </span>
                    <span class="aui-badge aui-badge-neutral">
                        <span class="inline-block w-2 h-2 rounded-full"
                              style="background-color: {{ $autoActive ? 'var(--aui-status-success-text)' : 'var(--aui-text-muted)' }};"></span>
                        <span>{{ __('Absence auto :') }} {{ $autoActive ? __('Active') : __('Manuelle') }}</span>
                    </span>
                    <a href="{{ route('emploiTemps.index') }}" class="aui-btn aui-btn-ghost aui-btn-sm">
                        <i class="fas fa-arrow-left"></i>
                        <span>{{ __('Retour') }}</span>
                    </a>
                </div>
            </div>

            @if(!is_null($itemEmploiTemp->remarque) && $itemEmploiTemp->remarque !== '')
                <div class="border-t pt-3 text-xs" style="border-color: var(--aui-border); color: var(--aui-text-secondary);">
                    {!! $itemEmploiTemp->remarque !!}
                </div>
            @endif
        </div>
    </div>

    @if(
        (auth()->user()?->can('show-seancePlanning') && $itemEmploiTemp->seancePlannings->isNotEmpty())
        || auth()->user()?->can('create-seancePlanning')
        || (auth()->user()?->can('edit-seancePlanning') && $itemEmploiTemp->seancePlannings->isNotEmpty())
    )
        <div class="aui-card">
            <div class="aui-card-header">
                <h3 class="text-sm font-semibold flex items-center gap-2" style="color: var(--aui-text);">
                    <i class="fas fa-calendar-week" style="color: var(--aui-brand);"></i>
                    <span>{{ ucfirst(__('PkgAbsences::seancePlanning.plural')) }}</span>
                </h3>
            </div>
            <div class="p-0">
                @include('PkgAbsences::seancePlanning._index', [
                    'isMany' => true,
                    'contextKey' => $contextKeyShow,
                    'seancePlanning_scope' => ['emploi_temps_id' => $itemEmploiTemp->id],
                    'scope' => ['emploi_temps_id' => $itemEmploiTemp->id],
                    'lockedFields' => ['emploi_temps_id'],
                    'emploiTemps' => $emploiTemps ?? collect([$itemEmploiTemp]),
                    'groupes' => $groupes ?? collect(),
                    'seancePlanningPermissions' => $seancePlanningPermissions ?? [],
                    'seanceFormationPermissions' => $seanceFormationPermissions ?? [],
                ])
            </div>
        </div>
    @endif
</div>
@endsection
