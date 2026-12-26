@extends('PkgAbsences::emploiTemp._fields')

@section('emploiTemp-form')
@php
    $authUser = Auth::user();
    $formateurRestreint = (
        $authUser
        && !$authUser->hasAnyRole(['root', \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE])
        && $authUser->hasAnyRole([
            \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
            \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
        ])
        && $authUser->formateur
    ) ? $authUser->formateur : null;

    $isFormateurRestreint = $isFormateurRestreint ?? ($formateurRestreint !== null);
    $formateursAffiches = $isFormateurRestreint && $formateurRestreint
        ? collect([$formateurRestreint])
        : ($formateurs ?? collect());
    $selectedFormateurId = old(
        'formateur_id',
        $itemEmploiTemp?->formateur_id ?? $formateurRestreint?->id
    );
@endphp

<form
    class="crud-form custom-form context-state container"
    id="emploiTempForm"
    action="{{ isset($bulkEdit) && $bulkEdit ? route('emploiTemps.bulkUpdate') : ($itemEmploiTemp->id ? route('emploiTemps.update', $itemEmploiTemp->id) : route('emploiTemps.store')) }}"
    method="POST"
    novalidate>

    @csrf

    @if ($itemEmploiTemp->id)
        <input type="hidden" name="id" value="{{ $itemEmploiTemp->id }}">
        @method('PUT')
    @endif
    @if ($bulkEdit && !empty($emploiTemp_ids))
        @foreach ($emploiTemp_ids as $id)
            <input type="hidden" name="emploiTemp_ids[]" value="{{ $id }}">
        @endforeach
    @endif

    <div class="card-body">
        <div class="row">
            @if (!$bulkEdit && !$itemEmploiTemp->id)
                <div class="col-12 mb-2">
                    <div class="alert alert-light border py-2 px-3 small text-muted mb-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        La date de fin est fixée par défaut au <strong>31/07</strong>. Si cet emploi est activé, l'ancien emploi du temps actif est automatiquement clôturé sans générer de créneaux inutiles.
                    </div>
                </div>
            @endif

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="titre" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="titre" id="bulk_field_titre">
                        </div>
                    @endif
                    <label for="titre">
                        {{ ucfirst(__('PkgAbsences::emploiTemp.titre')) }}
                        <span class="text-danger">*</span>
                    </label>
                    <input
                        name="titre"
                        type="input"
                        class="form-control"
                        required
                        id="titre"
                        placeholder="{{ __('PkgAbsences::emploiTemp.titre') }}"
                        value="{{ old('titre', $itemEmploiTemp ? $itemEmploiTemp->titre : '') }}">
                    @error('titre')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="date_debut" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="date_debut" id="bulk_field_date_debut">
                        </div>
                    @endif
                    <label for="date_debut">
                        {{ ucfirst(__('PkgAbsences::emploiTemp.date_debut')) }}
                        <span class="text-danger">*</span>
                    </label>
                    <input
                        name="date_debut"
                        type="date"
                        class="form-control"
                        required
                        id="date_debut"
                        value="{{ old('date_debut', $itemEmploiTemp && $itemEmploiTemp->date_debut ? \Carbon\Carbon::parse($itemEmploiTemp->date_debut)->format('Y-m-d') : '') }}">
                    @error('date_debut')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="date_fin" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="date_fin" id="bulk_field_date_fin">
                        </div>
                    @endif
                    <label for="date_fin">
                        {{ ucfirst(__('PkgAbsences::emploiTemp.date_fin')) }}
                        <span class="text-danger">*</span>
                    </label>
                    <input
                        name="date_fin"
                        type="date"
                        class="form-control"
                        required
                        id="date_fin"
                        value="{{ old('date_fin', $itemEmploiTemp && $itemEmploiTemp->date_fin ? \Carbon\Carbon::parse($itemEmploiTemp->date_fin)->format('Y-m-d') : '') }}">
                    @error('date_fin')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="formateur_id" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="formateur_id" id="bulk_field_formateur_id">
                        </div>
                    @endif
                    <label for="formateur_id">
                        {{ ucfirst(__('PkgFormation::formateur.singular')) }}
                        <span class="text-danger">*</span>
                    </label>
                    @if (!$bulkEdit && $isFormateurRestreint)
                        <input type="hidden" name="formateur_id" value="{{ $selectedFormateurId }}">
                        <select id="formateur_id" class="form-control select2" disabled>
                            @foreach ($formateursAffiches as $formateur)
                                <option value="{{ $formateur->id }}" selected>
                                    {{ $formateur }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <select id="formateur_id" required name="formateur_id" class="form-control select2">
                            <option value="">Sélectionnez une option</option>
                            @foreach ($formateursAffiches as $formateur)
                                <option value="{{ $formateur->id }}"
                                    {{ (string) $selectedFormateurId === (string) $formateur->id ? 'selected' : '' }}>
                                    {{ $formateur }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                    @error('formateur_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="annee_formation_id" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="annee_formation_id" id="bulk_field_annee_formation_id">
                        </div>
                    @endif
                    <label for="annee_formation_id">
                        {{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}
                    </label>
                    <select id="annee_formation_id" name="annee_formation_id" class="form-control select2">
                        <option value="">Sélectionnez une option</option>
                        @foreach ($anneeFormations as $anneeFormation)
                            <option value="{{ $anneeFormation->id }}"
                                {{ (isset($itemEmploiTemp) && $itemEmploiTemp->annee_formation_id == $anneeFormation->id) || (old('annee_formation_id') == $anneeFormation->id) ? 'selected' : '' }}>
                                {{ $anneeFormation }}
                            </option>
                        @endforeach
                    </select>
                    @error('annee_formation_id')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="remarque" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-12">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="remarque" id="bulk_field_remarque">
                        </div>
                    @endif
                    <label for="remarque">{{ ucfirst(__('PkgAbsences::emploiTemp.remarque')) }}</label>
                    <textarea name="remarque" class="form-control richText" id="remarque">{!! \App\Helpers\TextHelper::sanitizeTextarea(old('remarque', $itemEmploiTemp->remarque ?? '')) !!}</textarea>
                    @error('remarque')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="est_actif" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="est_actif" id="bulk_field_est_actif">
                        </div>
                    @endif
                    <label for="est_actif">
                        {{ ucfirst(__('PkgAbsences::emploiTemp.est_actif')) }}
                    </label>
                    <input type="hidden" name="est_actif" value="0">
                    <input
                        name="est_actif"
                        type="checkbox"
                        class="form-control d-block"
                        id="est_actif"
                        value="1"
                        {{ old('est_actif', $itemEmploiTemp ? $itemEmploiTemp->est_actif : 0) ? 'checked' : '' }}>
                    @error('est_actif')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>

            @php
                $emploiServiceFields = app(\Modules\PkgAbsences\Services\EmploiTempService::class);
                $defaultAutoAbsence = $itemEmploiTemp && $itemEmploiTemp->gestion_automatique_absence !== null
                    ? (bool) $itemEmploiTemp->gestion_automatique_absence
                    : $emploiServiceFields->getDefaultGestionAutomatiqueAbsence();
            @endphp
            <x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="gestion_automatique_absence" :bulkEdit="$bulkEdit">
                <div class="form-group col-12 col-md-6">
                    @if ($bulkEdit)
                        <div class="bulk-check">
                            <input type="checkbox" class="check-input" name="fields_modifiables[]" value="gestion_automatique_absence" id="bulk_field_gestion_automatique_absence">
                        </div>
                    @endif
                    <label for="gestion_automatique_absence">
                        Gestion automatique des absences
                    </label>
                    <div class="custom-control custom-checkbox mt-1">
                        <input type="hidden" name="gestion_automatique_absence" value="0">
                        <input
                            name="gestion_automatique_absence"
                            type="checkbox"
                            class="custom-control-input"
                            id="gestion_automatique_absence"
                            value="1"
                            {{ old('gestion_automatique_absence', $defaultAutoAbsence) ? 'checked' : '' }}>
                        <label class="custom-control-label font-weight-normal" for="gestion_automatique_absence">
                            Créer automatiquement les séances du créneau courant et clôturer à l'expiration (hors anciennes séances manuelles)
                        </label>
                    </div>
                    @error('gestion_automatique_absence')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </x-form-field>
        </div>
    </div>

    <div class="card-footer">
        <a href="{{ route('emploiTemps.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemEmploiTemp->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>
@endsection
