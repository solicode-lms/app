@extends('PkgAbsences::seanceFormation._fields')

@section('seanceFormation-form')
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
        </div>
    </div>

    <div class="card-footer">
        <a href="{{ route('seanceFormations.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemSeanceFormation->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>
@endsection
