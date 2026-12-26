@extends('PkgAbsences::emploiTemp._show')

@section('emploiTemp-show')
@php
    $emploiTempServiceShow = app(\Modules\PkgAbsences\Services\EmploiTempService::class);
    $autoActive = $emploiTempServiceShow->estGestionAutomatiqueActive($itemEmploiTemp);
    $debutLabel = $itemEmploiTemp->date_debut ? \Carbon\Carbon::parse($itemEmploiTemp->date_debut)->format('d/m/Y') : '—';
    $finLabel = $itemEmploiTemp->date_fin ? \Carbon\Carbon::parse($itemEmploiTemp->date_fin)->format('d/m/Y') : '—';
@endphp
<div id="emploiTemp-crud-show" data-emploi-temp-id="{{ $itemEmploiTemp->id }}">
    <div class="card border mb-3">
        <div class="card-body py-2 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                <div>
                    <h5 class="mb-1 font-weight-bold text-dark">{{ $itemEmploiTemp->titre }}</h5>
                    <div class="small text-muted d-flex flex-wrap align-items-center" style="gap: 12px;">
                        <span><i class="far fa-calendar-alt mr-1"></i>Du {{ $debutLabel }} au {{ $finLabel }}</span>
                        @if($itemEmploiTemp->formateur)
                            <span><i class="fas fa-chalkboard-teacher mr-1"></i>{{ $itemEmploiTemp->formateur }}</span>
                        @endif
                        @if($itemEmploiTemp->anneeFormation)
                            <span><i class="fas fa-graduation-cap mr-1"></i>{{ $itemEmploiTemp->anneeFormation }}</span>
                        @endif
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                    <span class="badge bg-white border {{ $itemEmploiTemp->est_actif ? 'text-dark' : 'text-muted' }} font-weight-normal py-1 px-2">
                        <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: {{ $itemEmploiTemp->est_actif ? '#28a745' : '#adb5bd' }};"></span>
                        {{ $itemEmploiTemp->est_actif ? 'Actif' : 'Inactif' }}
                    </span>
                    <span class="badge bg-white border {{ $autoActive ? 'text-dark' : 'text-muted' }} font-weight-normal py-1 px-2">
                        <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: {{ $autoActive ? '#28a745' : '#adb5bd' }};"></span>
                        Absence auto : {{ $autoActive ? 'Active' : 'Manuelle' }}
                    </span>
                </div>
            </div>

            @if(!is_null($itemEmploiTemp->remarque) && $itemEmploiTemp->remarque !== '')
                <div class="border-top pt-2 mt-2 small text-muted">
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
        <div class="card border mb-3 show-has-many">
            <div class="card-header bg-white py-2 px-3">
                <strong class="text-dark"><i class="fas fa-calendar-week text-muted mr-1"></i>{{ ucfirst(__('PkgAbsences::seancePlanning.plural')) }}</strong>
            </div>
            <div class="card-body p-2">
                @include('PkgAbsences::seancePlanning._index', ['isMany' => true, 'edit_has_many' => false, 'contextKey' => 'emploiTemp.show_' . $itemEmploiTemp->id])
            </div>
        </div>
    @endif

    <div class="card-footer bg-white border-top">
        <a href="{{ route('emploiTemps.index') }}" class="btn btn-default border form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        @can('edit-emploiTemp')
            @can('update', $itemEmploiTemp)
                <a href="{{ route('emploiTemps.edit', ['emploiTemp' => $itemEmploiTemp->id]) }}" data-id="{{$itemEmploiTemp->id}}" class="btn btn-default border ml-2 editEntity">
                    <i class="fas fa-pen-square text-muted mr-1"></i>Modifier
                </a>
            @endcan
        @endcan
    </div>
</div>
@endsection
