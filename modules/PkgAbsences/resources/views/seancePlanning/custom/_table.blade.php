@extends('PkgAbsences::seancePlanning._table')

@section('seancePlanning-table')
<div class="card-body p-0 crud-card-body" id="seancePlannings-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $seancePlannings_permissions['edit-seancePlanning'] || $seancePlannings_permissions['destroy-seancePlanning'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="22" field="emploi_temps_id" modelname="seancePlanning" label="Emploi du temps" />
                <x-sortable-column :sortable="true" width="16" field="groupe_id" modelname="seancePlanning" label="Groupe" />
                <th style="width: 14%;">Jour</th>
                <th style="width: 10%;">Séance</th>
                <th style="width: 16%;">Formateur</th>
                <th style="width: 10%;">Confirmée</th>
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('seancePlanning-table-tbody')
            @foreach ($seancePlannings_data as $seancePlanning)
                <tr id="seancePlanning-row-{{$seancePlanning->id}}" data-id="{{$seancePlanning->id}}">
                    <x-checkbox-row :item="$seancePlanning" :bulkEdit="$bulkEdit" />
                    <td style="white-space: normal;">{{ $seancePlanning->emploiTemps }}</td>
                    <td style="white-space: normal;">{{ $seancePlanning->groupe?->code ?? $seancePlanning->groupe }}</td>
                    <td style="white-space: normal;">{{ $seancePlanning->jour_semaine_label }}</td>
                    <td style="white-space: normal;"><span class="badge badge-info">{{ $seancePlanning->code_seance }}</span></td>
                    <td style="white-space: normal;">{{ $seancePlanning->emploiTemps?->formateur ?? '—' }}</td>
                    <td style="white-space: normal;">
                        @if($seancePlanning->est_confirmee)
                            <span class="badge badge-success">Oui</span>
                        @else
                            <span class="badge badge-secondary">Non</span>
                        @endif
                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                            <div class="actions-secondary-group">
                                <button type="button"
                                    class="btn btn-xs btn-success btn-lancer-planning mr-1"
                                    data-url="{{ route('seancePlannings.confirmer', ['id' => $seancePlanning->id]) }}"
                                    title="Confirmer et lancer l'appel aujourd'hui">
                                    <i class="fas fa-play"></i>
                                </button>
                            </div>
                            <div class="actions-main-group">
                                @if($seancePlannings_permissions['edit-seancePlanning'] && $seancePlannings_permissionsByItem['update'][$seancePlanning->id])
                                    <a href="{{ route('seancePlannings.edit', ['seancePlanning' => $seancePlanning->id]) }}" data-id="{{$seancePlanning->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                        <i class="fas fa-pen-square"></i>
                                    </a>
                                @endif
                                @if($seancePlannings_permissions['show-seancePlanning'] && $seancePlannings_permissionsByItem['view'][$seancePlanning->id])
                                    <a href="{{ route('seancePlannings.show', ['seancePlanning' => $seancePlanning->id]) }}" data-id="{{$seancePlanning->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                @endif
                                @if($seancePlannings_permissions['destroy-seancePlanning'] && $seancePlannings_permissionsByItem['delete'][$seancePlanning->id])
                                    <form class="context-state" action="{{ route('seancePlannings.destroy',['seancePlanning' => $seancePlanning->id]) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$seancePlanning->id}}">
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
    $(function () {
        $(document).off('click.pkgabsencesPlanning', '.btn-lancer-planning').on('click.pkgabsencesPlanning', '.btn-lancer-planning', function () {
            const $btn = $(this);
            const csrfToken = $('meta[name="csrf-token"]').attr('content');
            $btn.prop('disabled', true);

            $.ajax({
                url: $btn.data('url'),
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                success: function (res) {
                    if (window.toastr && res && res.message) {
                        window.toastr.success(res.message);
                    }
                    if (res && res.redirect_url) {
                        window.location.href = res.redirect_url;
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erreur lors du lancement.';
                    if (window.toastr) {
                        window.toastr.error(msg);
                    }
                    $btn.prop('disabled', false);
                }
            });
        });
    });
</script>
@endsection
