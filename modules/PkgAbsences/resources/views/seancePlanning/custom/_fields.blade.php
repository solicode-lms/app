@extends('PkgAbsences::seancePlanning._fields')

@section('seancePlanning-form')
@php
    $joursSemaineOptions = \Modules\PkgAbsences\Models\SeancePlanning::JOURS_SEMAINE;
    $seancesOptions = app(\Modules\PkgRealisationTache\Services\SeanceService::class)->getSeances();
@endphp
<form
    class="crud-form custom-form context-state container"
    id="seancePlanningForm"
    action="{{ isset($bulkEdit) && $bulkEdit ? route('seancePlannings.bulkUpdate') : ($itemSeancePlanning->id ? route('seancePlannings.update', $itemSeancePlanning->id) : route('seancePlannings.store')) }}"
    method="POST"
    novalidate>

    @csrf

    @if ($itemSeancePlanning->id)
        <input type="hidden" name="id" value="{{ $itemSeancePlanning->id }}">
        @method('PUT')
    @endif
    @if ($bulkEdit && !empty($seancePlanning_ids))
        @foreach ($seancePlanning_ids as $id)
            <input type="hidden" name="seancePlanning_ids[]" value="{{ $id }}">
        @endforeach
    @endif

    <div class="card-body">
        <div class="row">
            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeancePlanning" field="emploi_temps_id" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="emploi_temps_id" id="bulk_field_emploi_temps_id">
                        </div>
                    @endif
                    <label for="emploi_temps_id">
                        {{ ucfirst(__('PkgAbsences::emploiTemp.singular')) }}
                        <span class="text-danger">*</span>
                    </label>
                    <select id="emploi_temps_id" required name="emploi_temps_id" class="form-control select2">
                        <option value="">Sélectionnez une option</option>
                        @foreach ($emploiTemps as $emploiTemp)
                            <option value="{{ $emploiTemp->id }}"
                                {{ (isset($itemSeancePlanning) && $itemSeancePlanning->emploi_temps_id == $emploiTemp->id) || (old('emploi_temps_id') == $emploiTemp->id) ? 'selected' : '' }}>
                                {{ $emploiTemp }}
                            </option>
                        @endforeach
                    </select>
                    @error('emploi_temps_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeancePlanning" field="groupe_id" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="groupe_id" id="bulk_field_groupe_id">
                        </div>
                    @endif
                    <label for="groupe_id">
                        {{ ucfirst(__('PkgApprenants::groupe.singular')) }}
                        <span class="text-danger">*</span>
                    </label>
                    <select id="groupe_id" required name="groupe_id" class="form-control select2">
                        <option value="">Sélectionnez une option</option>
                        @php
                            $selectedGroupeId = old('groupe_id', $itemSeancePlanning->groupe_id ?? ($groupes->count() === 1 ? $groupes->first()->id : null));
                        @endphp
                        @foreach ($groupes as $groupe)
                            <option value="{{ $groupe->id }}"
                                {{ (string) $selectedGroupeId === (string) $groupe->id ? 'selected' : '' }}>
                                {{ $groupe }}
                            </option>
                        @endforeach
                    </select>
                    @error('groupe_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeancePlanning" field="jour_semaine" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="jour_semaine" id="bulk_field_jour_semaine">
                        </div>
                    @endif
                    <label for="jour_semaine">
                        {{ ucfirst(__('PkgAbsences::seancePlanning.jour_semaine')) }}
                        <span class="text-danger">*</span>
                    </label>
                    <select id="jour_semaine" required name="jour_semaine" class="form-control select2">
                        <option value="">Sélectionnez un jour</option>
                        @foreach ($joursSemaineOptions as $numJour => $libelleJour)
                            <option value="{{ $numJour }}"
                                {{ (int) old('jour_semaine', $itemSeancePlanning->jour_semaine ?? 0) === (int) $numJour ? 'selected' : '' }}>
                                {{ $libelleJour }}
                            </option>
                        @endforeach
                    </select>
                    @error('jour_semaine')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeancePlanning" field="code_seance" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="code_seance" id="bulk_field_code_seance">
                        </div>
                    @endif
                    <label for="code_seance">
                        {{ ucfirst(__('PkgAbsences::seancePlanning.code_seance')) }}
                        <span class="text-danger">*</span>
                    </label>
                    <select id="code_seance" required name="code_seance" class="form-control select2">
                        <option value="">Sélectionnez une séance</option>
                        @foreach ($seancesOptions as $seanceOpt)
                            <option value="{{ $seanceOpt['id'] }}"
                                {{ old('code_seance', $itemSeancePlanning->code_seance ?? '') === $seanceOpt['id'] ? 'selected' : '' }}>
                                {{ $seanceOpt['nom'] }}
                            </option>
                        @endforeach
                    </select>
                    @error('code_seance')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeancePlanning" field="est_confirmee" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="est_confirmee" id="bulk_field_est_confirmee">
                        </div>
                    @endif
                    <label for="est_confirmee">
                        {{ ucfirst(__('PkgAbsences::seancePlanning.est_confirmee')) }}
                    </label>
                    <input type="hidden" name="est_confirmee" value="0">
                    <input
                        name="est_confirmee"
                        type="checkbox"
                        class="form-control d-block"
                        id="est_confirmee"
                        value="1"
                        {{ old('est_confirmee', $itemSeancePlanning ? $itemSeancePlanning->est_confirmee : 0) ? 'checked' : '' }}>
                    @error('est_confirmee')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeancePlanning" field="remarque" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-12">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="remarque" id="bulk_field_remarque">
                        </div>
                    @endif
                    <label for="remarque">{{ ucfirst(__('PkgAbsences::seancePlanning.remarque')) }}</label>
                    <textarea name="remarque" class="form-control richText" id="remarque">{!! \App\Helpers\TextHelper::sanitizeTextarea(old('remarque', $itemSeancePlanning->remarque ?? '')) !!}</textarea>
                    @error('remarque')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>
        </div>
    </div>

    <div class="card-footer">
        <a href="{{ route('seancePlannings.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemSeancePlanning->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>
@endsection
