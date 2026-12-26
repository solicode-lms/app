@extends('PkgAbsences::seanceFormation._fields')

@section('seanceFormation-form')
@php
    $seancesTimingList = app(\Modules\PkgRealisationTache\Services\SeanceService::class)->getSeances();
    $seancesTimingMap = collect($seancesTimingList)->keyBy('id')->map(fn ($s) => [
        'debut' => $s['debut'] ?? '00:00',
        'fin' => $s['fin'] ?? '23:59',
    ]);
    $defaultPlanningId = (!$bulkEdit && !$itemSeanceFormation->id && isset($seancePlannings) && count($seancePlannings) === 1)
        ? $seancePlannings->first()->id
        : null;
    $selectedPlanningId = old('seance_planning_id', $itemSeanceFormation->seance_planning_id ?: $defaultPlanningId);
    $calculatedSeance = !$bulkEdit
        ? app(\Modules\PkgAbsences\Services\SeanceFormationService::class)->dataCalcul([
            'id' => $itemSeanceFormation->id,
            'seance_planning_id' => $selectedPlanningId,
        ])
        : null;
@endphp
<form
    class="crud-form custom-form context-state container"
    id="seanceFormationForm"
    action="{{ isset($bulkEdit) && $bulkEdit ? route('seanceFormations.bulkUpdate') : ($itemSeanceFormation->id ? route('seanceFormations.update', $itemSeanceFormation->id) : route('seanceFormations.store')) }}"
    method="POST"
    novalidate>

    @csrf

    @if ($itemSeanceFormation->id)
        <input type="hidden" name="id" value="{{ $itemSeanceFormation->id }}">
        @method('PUT')
    @endif
    @if ($bulkEdit && !empty($seanceFormation_ids))
        @foreach ($seanceFormation_ids as $id)
            <input type="hidden" name="seanceFormation_ids[]" value="{{ $id }}">
        @endforeach
    @endif

    <div class="card-body">
        <div class="row">
            @if (!$bulkEdit && !$itemSeanceFormation->id)
                <div class="col-12 mb-2">
                    <div class="alert alert-info py-2 px-3 small mb-2">
                        <i class="fas fa-calendar-check mr-1"></i>
                        Sélectionnez la <strong>Séance planifiée</strong> : le <strong>Groupe</strong> et le <strong>Créneau horaire</strong> sont automatiquement déduits de celle-ci.
                    </div>
                </div>
            @endif

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="seance_planning_id" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input
                                type="checkbox"
                                class="check-input"
                                name="fields_modifiables[]"
                                value="seance_planning_id"
                                id="bulk_field_seance_planning_id"
                                title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
                        </div>
                    @endif
                    <label for="seance_planning_id">
                        Séance planifiée
                        @unless ($bulkEdit)
                            <span class="text-danger">*</span>
                        @endunless
                    </label>
                    <select
                        id="seance_planning_id"
                        name="seance_planning_id"
                        class="form-control select2"
                        data-calcul="true"
                        {{ $bulkEdit ? '' : 'required' }}>
                        <option value="">Sélectionnez une séance planifiée</option>
                        @foreach ($seancePlannings as $seancePlanning)
                            <option value="{{ $seancePlanning->id }}"
                                {{ (string) $selectedPlanningId === (string) $seancePlanning->id ? 'selected' : '' }}>
                                {{ $seancePlanning }}
                            </option>
                        @endforeach
                    </select>
                    @error('seance_planning_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="date_seance" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input
                                type="checkbox"
                                class="check-input"
                                name="fields_modifiables[]"
                                value="date_seance"
                                id="bulk_field_date_seance"
                                title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
                        </div>
                    @endif
                    <label for="date_seance">Date de séance <span class="text-danger">*</span></label>
                    <input
                        name="date_seance"
                        type="date"
                        class="form-control"
                        required
                        id="date_seance"
                        value="{{ old('date_seance', $itemSeanceFormation->date_seance ? \Carbon\Carbon::parse($itemSeanceFormation->date_seance)->format('Y-m-d') : date('Y-m-d')) }}">
                    @error('date_seance')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            @if (!$bulkEdit)
                <div class="form-group col-12 col-md-6">
                    <label for="seance_formation_groupe_display">Groupe</label>
                    <input
                        type="text"
                        id="seance_formation_groupe_display"
                        name="groupe_label"
                        class="form-control bg-light"
                        readonly
                        value="{{ $calculatedSeance?->groupe_label ?? '' }}"
                        placeholder="Rempli automatiquement selon la séance planifiée">
                </div>

                <div class="form-group col-12 col-md-6">
                    <label for="seance_formation_creneau_display">Créneau horaire</label>
                    <input
                        type="text"
                        id="seance_formation_creneau_display"
                        name="creneau_label"
                        class="form-control bg-light"
                        readonly
                        value="{{ $calculatedSeance?->creneau_label ?? '' }}"
                        placeholder="Rempli automatiquement selon la séance planifiée">
                    <input
                        type="hidden"
                        id="code_seance_calcule"
                        name="code_seance_calcule"
                        value="{{ $calculatedSeance?->code_seance_calcule ?? '' }}">
                </div>
            @endif

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="remarque" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-12">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input
                                type="checkbox"
                                class="check-input"
                                name="fields_modifiables[]"
                                value="remarque"
                                id="bulk_field_remarque"
                                title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
                        </div>
                    @endif
                    <label for="remarque">Remarque</label>
                    <textarea name="remarque" class="form-control richText" id="remarque">{!! \App\Helpers\TextHelper::sanitizeTextarea(old('remarque', $itemSeanceFormation->remarque ?? '')) !!}</textarea>
                    @error('remarque')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="est_cloturee" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input
                                type="checkbox"
                                class="check-input"
                                name="fields_modifiables[]"
                                value="est_cloturee"
                                id="bulk_field_est_cloturee"
                                title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
                        </div>
                    @endif
                    <label for="est_cloturee">Séance clôturée</label>
                    <input type="hidden" name="est_cloturee" value="0">
                    <input
                        name="est_cloturee"
                        type="checkbox"
                        class="form-control d-block"
                        id="est_cloturee"
                        value="1"
                        {{ old('est_cloturee', $itemSeanceFormation ? $itemSeanceFormation->est_cloturee : 0) ? 'checked' : '' }}>
                </div>
            </x-form-field>

            @if (!$bulkEdit)
                <div class="form-group col-12 col-md-6">
                    <label for="forcer_confirmation_apprenant">Forcer la confirmation apprenant</label>
                    <div class="custom-control custom-checkbox mt-1">
                        <input type="hidden" name="forcer_confirmation_apprenant" value="0">
                        <input
                            type="checkbox"
                            class="custom-control-input"
                            id="forcer_confirmation_apprenant"
                            name="forcer_confirmation_apprenant"
                            value="1"
                            {{ old('forcer_confirmation_apprenant', $itemSeanceFormation ? ($itemSeanceFormation->forcer_confirmation_apprenant ?? false) : false) ? 'checked' : '' }}>
                        <label class="custom-control-label font-weight-normal" for="forcer_confirmation_apprenant">
                            Envoyer la demande aux apprenants même si la séance est déjà passée
                        </label>
                    </div>
                </div>

                <div class="col-12 d-none" id="seance-passee-form-warning">
                    <div class="alert alert-warning py-2 px-3 small mb-0">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>Séance déjà passée (n'est plus en cours) :</strong> les apprenants ne recevront pas de demande pour confirmer leur présence, sauf si vous cochez l'option <em>« Forcer la confirmation apprenant »</em>.
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="card-footer">
        <a href="{{ route('seanceFormations.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemSeanceFormation->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>

@if (!$bulkEdit)
<script>
    $(function () {
        const timings = @json($seancesTimingMap);
        const $dateInput = $('#date_seance');
        const $codeCalcule = $('#code_seance_calcule');
        const $forcerCheck = $('#forcer_confirmation_apprenant');
        const $clotureCheck = $('#est_cloturee');
        const $warning = $('#seance-passee-form-warning');

        function refreshPastWarning() {
            const dateStr = $dateInput.val();
            const code = $codeCalcule.val();
            if (!dateStr || !code || !timings[code] || $forcerCheck.is(':checked') || $clotureCheck.is(':checked')) {
                $warning.addClass('d-none');
                return;
            }
            const endAt = new Date(dateStr + 'T' + timings[code].fin + ':00');
            const isPast = !isNaN(endAt.getTime()) && (new Date() > endAt);
            $warning.toggleClass('d-none', !isPast);
        }

        $dateInput.on('change input', refreshPastWarning);
        $codeCalcule.on('change', refreshPastWarning);
        $forcerCheck.on('change', refreshPastWarning);
        $clotureCheck.on('change', refreshPastWarning);
        refreshPastWarning();
    });
</script>
@endif
@endsection
