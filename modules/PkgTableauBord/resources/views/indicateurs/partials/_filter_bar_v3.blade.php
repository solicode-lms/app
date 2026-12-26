<div class="aui-card p-3.5">
    <form method="GET" action="{{ url()->current() }}" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 md:grid-cols-12">
        @if(!empty($from))
            <input type="hidden" name="from" value="{{ $from }}">
        @endif

        <div class="md:col-span-3">
            <label class="aui-label">{{ __('Filière') }}</label>
            <select name="filiere_id" class="aui-select aui-select-sm">
                <option value="">{{ __('Toutes les filières') }}</option>
                @foreach(($filieres ?? collect()) as $f)
                    <option value="{{ $f->id }}" @selected((int) ($selectedFiliereId ?? 0) === (int) $f->id)>
                        {{ $f->code ? $f->code . ' — ' : '' }}{{ $f->nom }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-3">
            <label class="aui-label">{{ __('Cohorte (Groupe)') }}</label>
            <select name="groupe_id" class="aui-select aui-select-sm">
                <option value="">{{ __('Tous les groupes') }}</option>
                @foreach(($groupes ?? collect()) as $g)
                    <option value="{{ $g->id }}" @selected((int) ($selectedGroupeId ?? 0) === (int) $g->id)>
                        {{ $g->code ?? $g->nom }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-3">
            <label class="aui-label">{{ __('Session (Projet)') }}</label>
            <select name="projet_id" class="aui-select aui-select-sm">
                <option value="">{{ __('Tous les projets') }}</option>
                @foreach(($projets ?? collect()) as $p)
                    <option value="{{ $p->id }}" @selected((int) ($selectedProjetId ?? 0) === (int) $p->id)>
                        {{ $p->titre }}
                    </option>
                @endforeach
            </select>
        </div>

        @if(empty($isAnonymized) && ($formateurs ?? collect())->isNotEmpty())
            <div class="md:col-span-2">
                <label class="aui-label">{{ __('Formateur') }}</label>
                <select name="formateur_id" class="aui-select aui-select-sm">
                    <option value="">{{ __('Tous') }}</option>
                    @foreach($formateurs as $form)
                        <option value="{{ $form->id }}" @selected((int) ($selectedFormateurId ?? 0) === (int) $form->id)>
                            {{ trim(($form->prenom ?? '') . ' ' . ($form->nom ?? '')) }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="flex items-center gap-1.5 md:col-span-1">
            <button type="submit" class="aui-btn aui-btn-primary aui-btn-sm flex-1 justify-center" title="{{ __('Filtrer') }}">
                <i class="fas fa-filter"></i>
            </button>
            <a href="{{ url()->current() . (!empty($from) ? '?from=' . urlencode($from) : '') }}"
               class="aui-btn aui-btn-secondary aui-btn-icon-sm"
               title="{{ __('Réinitialiser') }}">
                <i class="fas fa-undo"></i>
            </a>
        </div>
    </form>
</div>
