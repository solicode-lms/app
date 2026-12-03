@extends('PkgAbsences::presence._table')

@section('presence-table')
@php
    $user = auth()->user();
    $peutFaireAppelRole = $user && $user->hasAnyRole([
        'root',
        \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE,
        \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
    ]);
    $scopedSeanceId = app(\Modules\Core\Services\ViewStateService::class)->get('scope.presence.seance_formation_id');
    $liveSeanceCounts = !empty($scopedSeanceId)
        ? app(\Modules\PkgAbsences\Services\PresenceService::class)->getStatutCountsForSeance((int) $scopedSeanceId)
        : null;
@endphp
<div class="card-body p-0 crud-card-body" id="presences-crud-card-body">
    <table class="table table-striped table-hover text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead>
            <tr>
                @php
                    $bulkEdit = $presences_permissions['edit-presence'] || $presences_permissions['destroy-presence'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="32" field="apprenant_id" modelname="presence" label="Apprenant" />
                <th style="width: 32%;">Séance</th>
                <th style="width: 22%;">État</th>
                <th class="text-center" style="width: 14%;">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('presence-table-tbody')
            @foreach ($presences_data as $presence)
                @php
                    $statut = $presence->statut;
                    $statutCode = $statut['code'] ?? '';
                    $activite = $presence->activite_tache;
                    $sf = $presence->seanceFormation;
                    $planning = $sf?->seancePlanning;
                    $groupe = $planning?->groupe;
                    $formateur = $planning?->emploiTemps?->formateur;
                    $dateSeanceLabel = $sf?->date_seance
                        ? \Carbon\Carbon::parse($sf->date_seance)->format('d/m/Y')
                        : '—';
                    $estCloturee = (bool) ($sf?->est_cloturee ?? false);
                    $peutFaireAppel = $peutFaireAppelRole && !$estCloturee;
                @endphp
                <tr id="presence-row-{{$presence->id}}" data-id="{{$presence->id}}">
                    <x-checkbox-row :item="$presence" :bulkEdit="$bulkEdit" />

                    <td class="text-wrap" style="white-space: normal;">
                        <div class="font-weight-bold">{{ $presence->apprenant }}</div>
                        <div class="small text-muted">
                            @if($presence->confirme_apprenant_at)
                                <i class="fas fa-check text-info mr-1"></i>Confirmé à {{ \Carbon\Carbon::parse($presence->confirme_apprenant_at)->format('H:i') }}
                            @else
                                <span>Non confirmé par l'apprenant</span>
                            @endif
                        </div>
                    </td>

                    <td class="text-wrap" style="white-space: normal;">
                        <div class="d-flex align-items-center flex-wrap mb-1">
                            <span class="badge badge-dark mr-2">{{ $planning?->code_seance ?? '—' }}</span>
                            <strong>{{ $dateSeanceLabel }}</strong>
                        </div>
                        <div class="small text-muted">
                            @if($groupe)
                                <span class="badge badge-light border mr-1">
                                    <i class="fas fa-users mr-1 text-primary"></i>{{ $groupe->code ?? $groupe->nom }}
                                </span>
                            @endif
                            @if($formateur)
                                <span class="d-inline-block">
                                    <i class="fas fa-chalkboard-teacher mr-1"></i>{{ $formateur }}
                                </span>
                            @endif
                        </div>
                    </td>

                    <td class="text-wrap" style="white-space: normal;">
                        <span class="badge badge-{{ $statut['badge'] ?? 'secondary' }} presence-statut-badge" data-presence-id="{{ $presence->id }}">
                            <i class="{{ $statut['icon'] ?? 'fas fa-circle' }} mr-1"></i>
                            {{ $statut['label'] ?? '—' }}
                        </span>
                        @if(!empty($activite['label']))
                            <div class="small mt-1 {{ !empty($activite['has_activity']) ? 'text-primary' : 'text-muted' }}">
                                <i class="fas fa-tasks mr-1"></i>{{ $activite['label'] }}
                            </div>
                        @endif
                    </td>

                    <td class="text-right wrappable" style="max-width: 190px;">
                        <div class="btn-group btn-group-sm" role="group">
                            <div class="actions-main-group d-flex align-items-center" style="gap: 4px;">
                                @if($peutFaireAppel)
                                    <button type="button"
                                        class="btn btn-xs btn-default border {{ $statutCode === \Modules\PkgAbsences\Services\PresenceService::STATUT_PRESENT ? 'bg-light border-secondary font-weight-bold text-success' : 'text-muted' }} btn-presence-statut"
                                        data-toggle="tooltip"
                                        title="Marquer comme présent"
                                        data-url="{{ route('presences.changerStatut', ['id' => $presence->id]) }}"
                                        data-est-present="1">
                                        <i class="fas fa-user-check {{ $statutCode === \Modules\PkgAbsences\Services\PresenceService::STATUT_PRESENT ? 'text-success' : '' }}"></i>
                                    </button>
                                    <button type="button"
                                        class="btn btn-xs btn-default border {{ $statutCode === \Modules\PkgAbsences\Services\PresenceService::STATUT_ABSENT ? 'bg-light border-secondary font-weight-bold text-danger' : 'text-muted' }} btn-presence-statut"
                                        data-toggle="tooltip"
                                        title="Marquer comme absent"
                                        data-url="{{ route('presences.changerStatut', ['id' => $presence->id]) }}"
                                        data-est-present="0">
                                        <i class="fas fa-user-times {{ $statutCode === \Modules\PkgAbsences\Services\PresenceService::STATUT_ABSENT ? 'text-danger' : '' }}"></i>
                                    </button>
                                @endif

                                @if($presences_permissions['edit-presence'] && $presences_permissionsByItem['update'][$presence->id])
                                    <a href="{{ route('presences.edit', ['presence' => $presence->id]) }}" data-id="{{$presence->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                        <i class="fas fa-pen-square"></i>
                                    </a>
                                @endif

                                @if($presences_permissions['show-presence'] && $presences_permissionsByItem['view'][$presence->id])
                                    <a href="{{ route('presences.show', ['presence' => $presence->id]) }}" data-id="{{$presence->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                @endif

                                @if($presences_permissions['destroy-presence'] && $presences_permissionsByItem['delete'][$presence->id])
                                    <form class="context-state" action="{{ route('presences.destroy', ['presence' => $presence->id]) }}" method="POST" style="display: inline;">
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

<script>
    (function ($) {
        @if($liveSeanceCounts !== null)
        const $showRoot = $('#seanceFormation-crud-show[data-seance-formation-id="{{ (int) $scopedSeanceId }}"]');
        if ($showRoot.length) {
            const counts = @json($liveSeanceCounts);
            $showRoot.find('[data-sf-stat="PRESENT"]').text(counts.PRESENT ?? 0);
            $showRoot.find('[data-sf-stat="A_VERIFIER"]').text(counts.A_VERIFIER ?? 0);
            $showRoot.find('[data-sf-stat="EN_ATTENTE"]').text(counts.EN_ATTENTE ?? 0);
            $showRoot.find('[data-sf-stat="ABSENT"]').text(counts.ABSENT ?? 0);
            $showRoot.find('#btn-sf-valider-confirmes').prop('disabled', !(counts.A_VERIFIER > 0));
            $showRoot.find('#btn-sf-appel-groupe, #btn-sf-marquer-presents, #btn-sf-marquer-absents').prop('disabled', !(counts.EN_ATTENTE > 0));
        }
        @endif

        $(document).off('click.pkgabsencesStatut', '.btn-presence-statut').on('click.pkgabsencesStatut', '.btn-presence-statut', function (e) {
            e.preventDefault();
            const $btn = $(this);
            const url = $btn.data('url');
            const estPresent = $btn.data('est-present');
            if (!url) return;

            $btn.prop('disabled', true);
            $.ajax({
                url: url,
                type: 'PATCH',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    est_present: estPresent
                },
                success: function (res) {
                    if (window.toastr && res && res.message) {
                        window.toastr.success(res.message);
                    }
                    const presenceMgr = window.crudModalManagers && window.crudModalManagers['presence-crud'];
                    const presenceTable = presenceMgr && (presenceMgr.indexUI ? presenceMgr.indexUI.tableUI : presenceMgr.tableUI);
                    if (presenceTable && presenceTable.loadListAction) {
                        presenceTable.loadListAction.loadEntities(undefined, {}, true);
                    }

                    const sfMgr = window.crudModalManagers && window.crudModalManagers['seanceFormation-crud'];
                    const sfTable = sfMgr && (sfMgr.indexUI ? sfMgr.indexUI.tableUI : sfMgr.tableUI);
                    if (sfTable && sfTable.loadListAction) {
                        sfTable.loadListAction.loadEntities(undefined, {}, true);
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erreur lors de la mise à jour.';
                    if (window.toastr) {
                        window.toastr.error(msg);
                    } else {
                        alert(msg);
                    }
                    $btn.prop('disabled', false);
                }
            });
        });
    })(jQuery);
</script>
@endsection
