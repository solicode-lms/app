@php
    $filiereOptions = collect($filieres ?? [])->map(static fn ($f) => [
        'value' => (string) $f->id,
        'label' => ($f->code ? $f->code . ' — ' : '') . $f->nom,
    ])->values()->all();

    $groupeOptions = collect($groupes ?? [])->map(static fn ($g) => [
        'value' => (string) $g->id,
        'label' => (string) ($g->code ?? $g->nom),
    ])->values()->all();

    $projetOptions = collect($projets ?? [])->map(static fn ($p) => [
        'value' => (string) $p->id,
        'label' => (string) $p->titre,
    ])->values()->all();

    $formateurOptions = collect($formateurs ?? [])->map(static fn ($form) => [
        'value' => (string) $form->id,
        'label' => trim(($form->prenom ?? '') . ' ' . ($form->nom ?? '')),
    ])->values()->all();
@endphp

<div class="aui-card p-3.5"
     x-data="{
        submitting: false,
        submitFilter(clearNames = []) {
            if (this.submitting) return;
            this.submitting = true;
            this.$nextTick(() => {
                const form = this.$refs.filterForm;
                if (!form) return;
                clearNames.forEach((fieldName) => {
                    const input = form.querySelector('input[name=&quot;' + fieldName + '&quot;]');
                    if (input) input.value = '';
                });
                form.submit();
            });
        }
     }">
    <form x-ref="filterForm" method="GET" action="{{ url()->current() }}" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 md:grid-cols-12">
        @if(!empty($from))
            <input type="hidden" name="from" value="{{ $from }}">
        @endif

        <div class="md:col-span-3" @aui-select-change="submitFilter(['groupe_id', 'projet_id'])">
            <label class="aui-label">{{ __('Filière') }}</label>
            <x-ui.select
                name="filiere_id"
                size="sm"
                :options="$filiereOptions"
                :value="!empty($selectedFiliereId) ? (string) $selectedFiliereId : null"
                :placeholder="__('Toutes les filières')"
                :searchPlaceholder="__('Filtrer une filière...')"
                :emptyText="__('Aucune filière')"
            />
        </div>

        <div class="md:col-span-3" @aui-select-change="submitFilter(['projet_id'])">
            <label class="aui-label">{{ __('Cohorte (Groupe)') }}</label>
            <x-ui.select
                name="groupe_id"
                size="sm"
                :options="$groupeOptions"
                :value="!empty($selectedGroupeId) ? (string) $selectedGroupeId : null"
                :placeholder="__('Tous les groupes')"
                :searchPlaceholder="__('Filtrer une cohorte...')"
                :emptyText="__('Aucune cohorte')"
            />
        </div>

        <div class="md:col-span-3" @aui-select-change="submitFilter()">
            <label class="aui-label">{{ __('Session (Projet)') }}</label>
            <x-ui.select
                name="projet_id"
                size="sm"
                :options="$projetOptions"
                :value="!empty($selectedProjetId) ? (string) $selectedProjetId : null"
                :placeholder="__('Tous les projets')"
                :searchPlaceholder="__('Filtrer une session...')"
                :emptyText="__('Aucune session')"
            />
        </div>

        @if(empty($isAnonymized) && !empty($formateurOptions))
            <div class="md:col-span-2" @aui-select-change="submitFilter()">
                <label class="aui-label">{{ __('Formateur') }}</label>
                <x-ui.select
                    name="formateur_id"
                    size="sm"
                    :options="$formateurOptions"
                    :value="!empty($selectedFormateurId) ? (string) $selectedFormateurId : null"
                    :placeholder="__('Tous')"
                    :searchPlaceholder="__('Filtrer un formateur...')"
                    :emptyText="__('Aucun formateur')"
                />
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
