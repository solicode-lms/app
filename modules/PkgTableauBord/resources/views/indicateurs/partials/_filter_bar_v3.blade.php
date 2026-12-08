<div class="card card-outline card-info mb-3">
    <div class="card-body py-2">
        <form method="GET" action="{{ url()->current() }}" class="row align-items-end">
            @if(!empty($from))
                <input type="hidden" name="from" value="{{ $from }}">
            @endif

            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label class="small font-weight-bold text-muted mb-1">{{ __('Filière') }}</label>
                <select name="filiere_id" class="form-control form-control-sm">
                    <option value="">{{ __('Toutes les filières') }}</option>
                    @foreach(($filieres ?? collect()) as $f)
                        <option value="{{ $f->id }}" @selected((int) ($selectedFiliereId ?? 0) === (int) $f->id)>
                            {{ $f->code ? $f->code . ' — ' : '' }}{{ $f->nom }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label class="small font-weight-bold text-muted mb-1">{{ __('Cohorte (Groupe)') }}</label>
                <select name="groupe_id" class="form-control form-control-sm">
                    <option value="">{{ __('Tous les groupes') }}</option>
                    @foreach(($groupes ?? collect()) as $g)
                        <option value="{{ $g->id }}" @selected((int) ($selectedGroupeId ?? 0) === (int) $g->id)>
                            {{ $g->code ?? $g->nom }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label class="small font-weight-bold text-muted mb-1">{{ __('Session (Projet)') }}</label>
                <select name="projet_id" class="form-control form-control-sm">
                    <option value="">{{ __('Tous les projets') }}</option>
                    @foreach(($projets ?? collect()) as $p)
                        <option value="{{ $p->id }}" @selected((int) ($selectedProjetId ?? 0) === (int) $p->id)>
                            {{ $p->titre }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if(empty($isAnonymized) && ($formateurs ?? collect())->isNotEmpty())
                <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-muted mb-1">{{ __('Formateur') }}</label>
                    <select name="formateur_id" class="form-control form-control-sm">
                        <option value="">{{ __('Tous') }}</option>
                        @foreach($formateurs as $form)
                            <option value="{{ $form->id }}" @selected((int) ($selectedFormateurId ?? 0) === (int) $form->id)>
                                {{ trim(($form->prenom ?? '') . ' ' . ($form->nom ?? '')) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="col-md-1 col-sm-12 d-flex" style="gap: 0.25rem;">
                <button type="submit" class="btn btn-sm btn-info btn-block" title="{{ __('Filtrer') }}">
                    <i class="fas fa-filter"></i>
                </button>
                <a href="{{ url()->current() . (!empty($from) ? '?from=' . urlencode($from) : '') }}"
                   class="btn btn-sm btn-outline-secondary"
                   title="{{ __('Réinitialiser') }}">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>
