@extends('PkgAbsences::presence._table')

@section('presence-table')
@php
    $presenceServiceUi = app(\Modules\PkgAbsences\Services\PresenceService::class);
    $canValidatePresence = Auth::user()?->hasAnyRole([
        \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
        'root',
    ]) ?? false;
@endphp
<div class="card-body p-0 crud-card-body" id="presences-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $presences_permissions['edit-presence'] || $presences_permissions['destroy-presence'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="20" field="apprenant_id" modelname="presence" label="Apprenant" />
                <th style="width: 13%;">Date séance</th>
                <th style="width: 10%;">Séance</th>
                <th style="width: 13%;">Groupe</th>
                <th style="width: 16%;">Formateur</th>
                <th style="width: 15%;">État</th>
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('presence-table-tbody')
            @foreach ($presences_data as $presence)
                @php
                    $planning = $presence->seanceFormation?->seancePlanning;
                    $formateur = $planning?->emploiTemps?->formateur;
                    $statut = $presence->statut;
                    $isAVerifier = ($statut['code'] ?? '') === \Modules\PkgAbsences\Services\PresenceService::STATUT_A_VERIFIER;
                    $aActivite = $isAVerifier ? $presenceServiceUi->hasActivitePedagogiquePendantSeance($presence) : false;
                @endphp
                <tr id="presence-row-{{$presence->id}}" data-id="{{$presence->id}}">
                    <x-checkbox-row :item="$presence" :bulkEdit="$bulkEdit" />
                    <td style="white-space: normal;">
                        <strong>{{ $presence->apprenant }}</strong>
                        @if($presence->confirme_apprenant_at)
                            <div class="text-muted small">
                                Confirmé à {{ $presence->confirme_apprenant_at->format('H:i') }}
                            </div>
                        @endif
                    </td>
                    <td style="white-space: normal;">
                        {{ $presence->seanceFormation?->date_seance?->format('d/m/Y') ?? '—' }}
                    </td>
                    <td style="white-space: normal;">
                        <span class="badge badge-primary">{{ $planning?->code_seance ?? '—' }}</span>
                    </td>
                    <td style="white-space: normal;">
                        {{ $planning?->groupe?->code ?? $planning?->groupe?->nom ?? '—' }}
                    </td>
                    <td style="white-space: normal;">
                        {{ $formateur ?? '—' }}
                    </td>
                    <td style="white-space: normal;">
                        <span class="badge badge-{{ $statut['badge'] ?? 'secondary' }} presence-statut-badge" data-presence-id="{{ $presence->id }}">
                            <i class="{{ $statut['icon'] ?? 'fas fa-circle' }} mr-1"></i>
                            {{ $statut['label'] ?? '—' }}
                        </span>
                        @if($isAVerifier)
                            <div class="small mt-1">
                                @if($aActivite)
                                    <span class="text-success" title="Activité pédagogique détectée pendant la séance">
                                        <i class="fas fa-laptop-code mr-1"></i> Actif
                                    </span>
                                @else
                                    <span class="text-muted" title="Aucune activité tâche enregistrée pendant la séance">
                                        <i class="fas fa-pause-circle mr-1"></i> Sans activité tâche
                                    </span>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                            <div class="actions-secondary-group">
                                @if($canValidatePresence)
                                    <button type="button"
                                        class="btn btn-xs btn-success btn-presence-statut mr-1"
                                        data-url="{{ route('presences.changerStatut', ['id' => $presence->id]) }}"
                                        data-est-present="1"
                                        title="Marquer Présent">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button"
                                        class="btn btn-xs btn-danger btn-presence-statut mr-1"
                                        data-url="{{ route('presences.changerStatut', ['id' => $presence->id]) }}"
                                        data-est-present="0"
                                        title="Marquer Absent">
                                        <i class="fas fa-times"></i>
                                    </button>
                                @endif
                            </div>

                            <div class="actions-main-group">
                                @if($presences_permissions['edit-presence'] && $presences_permissionsByItem['update'][$presence->id])
                                    <a href="{{ route('presences.edit', ['presence' => $presence->id]) }}" data-id="{{$presence->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                        <i class="fas fa-pen-square"></i>
                                    </a>
                                @endif
                                @if($presences_permissions['show-presence'] && $presences_permissionsByItem['view'][$presence->id])
                                    <a href="{{ route('presences.show', ['presence' => $presence->id]) }}" data-id="{{$presence->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                @endif
                                @if($presences_permissions['destroy-presence'] && $presences_permissionsByItem['delete'][$presence->id])
                                    <form class="context-state" action="{{ route('presences.destroy',['presence' => $presence->id]) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$presence->id}}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </td>
                </tr>
            @endforeach
            @show
        </tbody>
    </table>
</div>

@if($canValidatePresence)
<script>
    $(function () {
        $(document).off('click.pkgabsencesStatut', '.btn-presence-statut').on('click.pkgabsencesStatut', '.btn-presence-statut', function () {
            const $btn = $(this);
            const url = $btn.data('url');
            const estPresent = $btn.data('est-present');
            const csrfToken = $('meta[name="csrf-token"]').attr('content');
            $btn.prop('disabled', true);

            $.ajax({
                url: url,
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                data: { est_present: estPresent },
                success: function (res) {
                    if (window.toastr && res && res.message) {
                        window.toastr.success(res.message);
                    }
                    const $filterForm = $('#presence-crud-filter-form');
                    if ($filterForm.length) {
                        $filterForm.trigger('submit');
                    } else {
                        window.location.reload();
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erreur de mise à jour.';
                    if (window.toastr) {
                        window.toastr.error(msg);
                    }
                    $btn.prop('disabled', false);
                }
            });
        });
    });
</script>
@endif
@endsection
