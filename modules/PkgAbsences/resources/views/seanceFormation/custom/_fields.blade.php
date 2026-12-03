@extends('PkgAbsences::seanceFormation._fields')

@section('seanceFormation-form')
@php
    $seancesTimingList = app(\Modules\PkgRealisationTache\Services\SeanceService::class)->getSeances();
    $seancesTimingMap = collect($seancesTimingList)->keyBy('id')->map(fn ($s) => [
        'debut' => $s['debut'] ?? '00:00',
        'fin' => $s['fin'] ?? '23:59',
    ]);
    $planningSeancesMap = isset($seancePlannings)
        ? collect($seancePlannings)->mapWithKeys(fn ($sp) => [$sp->id => $sp->code_seance])
        : collect();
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
                        <i class="fas fa-magic mr-1"></i>
                        Sélectionnez une <strong>Séance Planning</strong> existante, ou laissez ce champ vide et choisissez un <strong>Groupe</strong> + un <strong>Créneau (S1–S3)</strong> pour générer la séance planning automatiquement.
                    </div>
                </div>
            @endif

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="seance_planning_id" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    <label for="seance_planning_id">Séance planifiée (optionnel si Groupe + Séance renseignés)</label>
                    <select id="seance_planning_id" name="seance_planning_id" class="form-control select2">
                        <option value="">-- Génération automatique depuis Groupe & Séance --</option>
                        @foreach ($seancePlannings as $seancePlanning)
                            <option value="{{ $seancePlanning->id }}"
                                {{ (isset($itemSeanceFormation) && $itemSeanceFormation->seance_planning_id == $seancePlanning->id) || (old('seance_planning_id') == $seancePlanning->id) ? 'selected' : '' }}>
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

            @if (!$bulkEdit && !$itemSeanceFormation->id && isset($groupes, $seancesOptions))
                <div class="form-group col-12 col-md-6">
                    <label for="groupe_id">Groupe (si création automatique du planning)</label>
                    <select id="groupe_id" name="groupe_id" class="form-control select2">
                        <option value="">Sélectionnez un groupe</option>
                        @foreach ($groupes as $groupe)
                            <option value="{{ $groupe->id }}" {{ old('groupe_id') == $groupe->id ? 'selected' : '' }}>
                                {{ $groupe->code ?? $groupe->nom }} — {{ $groupe->nom }}
                            </option>
                        @endforeach
                    </select>
                    @error('groupe_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group col-12 col-md-6">
                    <label for="code_seance">Créneau horaire (S1, S2, S3)</label>
                    <select id="code_seance" name="code_seance" class="form-control select2">
                        <option value="">Sélectionnez un créneau</option>
                        @foreach ($seancesOptions as $seanceOpt)
                            <option value="{{ $seanceOpt['id'] }}" {{ old('code_seance') == $seanceOpt['id'] ? 'selected' : '' }}>
                                {{ $seanceOpt['nom'] }}
                            </option>
                        @endforeach
                    </select>
                    @error('code_seance')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            @endif

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="remarque" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-12">
                    <label for="remarque">Remarque</label>
                    <textarea name="remarque" class="form-control richText" id="remarque">{!! \App\Helpers\TextHelper::sanitizeTextarea(old('remarque', $itemSeanceFormation->remarque ?? '')) !!}</textarea>
                    @error('remarque')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="est_cloturee" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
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
        const planningCodes = @json($planningSeancesMap);
        const $dateInput = $('#date_seance');
        const $planningSelect = $('#seance_planning_id');
        const $codeSelect = $('#code_seance');
        const $forcerCheck = $('#forcer_confirmation_apprenant');
        const $clotureCheck = $('#est_cloturee');
        const $warning = $('#seance-passee-form-warning');

        function resolveSelectedCode() {
            const planningId = $planningSelect.val();
            if (planningId && planningCodes[planningId]) {
                return planningCodes[planningId];
            }
            if ($codeSelect.length && $codeSelect.val()) {
                return $codeSelect.val();
            }
            return @json($itemSeanceFormation->seancePlanning?->code_seance ?? null);
        }

        function refreshPastWarning() {
            const dateStr = $dateInput.val();
            const code = resolveSelectedCode();
            if (!dateStr || !code || !timings[code] || $forcerCheck.is(':checked') || $clotureCheck.is(':checked')) {
                $warning.addClass('d-none');
                return;
            }
            const endAt = new Date(dateStr + 'T' + timings[code].fin + ':00');
            const isPast = !isNaN(endAt.getTime()) && (new Date() > endAt);
            $warning.toggleClass('d-none', !isPast);
        }

        $dateInput.on('change input', refreshPastWarning);
        $planningSelect.on('change', refreshPastWarning);
        $codeSelect.on('change', refreshPastWarning);
        $forcerCheck.on('change', refreshPastWarning);
        $clotureCheck.on('change', refreshPastWarning);
        refreshPastWarning();
    });
</script>
@endif
@endsection
