@php
    $isFilterModal = (bool) ($isModal ?? request()->boolean('modal'));
    $resetFilterUrl = url()->current() . (!empty($from) ? '?from=' . urlencode($from) : '');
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

<div class="aui-card {{ $isFilterModal ? 'p-2.5' : 'p-3.5' }}"
     x-data="{
        inModal: {{ $isFilterModal ? 'true' : 'false' }},
        actionUrl: @js(url()->current()),
        resetUrl: @js($resetFilterUrl),
        submitting: false,
        buildUrl(form) {
            const params = new URLSearchParams();
            new FormData(form).forEach((val, key) => {
                const str = String(val ?? '').trim();
                if (str !== '') params.set(key, str);
            });
            const qs = params.toString();
            return this.actionUrl + (qs ? '?' + qs : '');
        },
        submitFilter(clearNames = []) {
            if (this.submitting) return;
            this.submitting = true;
            this.$nextTick(() => {
                const form = this.$refs.filterForm;
                if (!form) {
                    this.submitting = false;
                    return;
                }
                clearNames.forEach((fieldName) => {
                    const input = form.querySelector('input[name=&quot;' + fieldName + '&quot;]');
                    if (input) input.value = '';
                });
                if (this.inModal) {
                    window.dispatchEvent(new CustomEvent('gapp-widget-detail-navigate', {
                        detail: { url: this.buildUrl(form) }
                    }));
                    this.submitting = false;
                    return;
                }
                form.submit();
            });
        },
        resetFilter() {
            if (this.inModal) {
                window.dispatchEvent(new CustomEvent('gapp-widget-detail-navigate', {
                    detail: { url: this.resetUrl }
                }));
                return;
            }
            window.location.href = this.resetUrl;
        }
     }">
    @if($isFilterModal && (!empty($canToggleAnonymization) || !empty($isAnonymized)))
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2 border-b pb-2" style="border-color: var(--aui-border);">
            <span class="text-[11px] font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                <i class="fas fa-sliders-h mr-1"></i>{{ __('Périmètre d\'analyse') }}
            </span>
            @if(!empty($canToggleAnonymization))
                <button type="button"
                        @click="toggleAnonymization()"
                        :disabled="togglingAnonymization"
                        class="aui-badge cursor-pointer transition"
                        :class="isAnonymized ? 'aui-badge-warning' : 'aui-badge-neutral'"
                        :title="isAnonymized ? '{{ __('Anonymisation active : cliquer pour afficher les identités') }}' : '{{ __('Anonymisation désactivée : cliquer pour masquer les identités') }}'">
                    <i class="fas mr-1" :class="isAnonymized ? 'fa-user-secret' : 'fa-eye'"></i>
                    <span x-text="isAnonymized ? '{{ __('Mode Chercheur Anonymisé : Activé') }}' : '{{ __('Mode Chercheur Anonymisé : Désactivé') }}'">{{ !empty($isAnonymized) ? __('Mode Chercheur Anonymisé : Activé') : __('Mode Chercheur Anonymisé : Désactivé') }}</span>
                </button>
            @elseif(!empty($isAnonymized))
                <span class="aui-badge aui-badge-warning">
                    <i class="fas fa-user-secret mr-1"></i>{{ __('Mode Chercheur Anonymisé') }}
                </span>
            @endif
        </div>
    @endif
    <form x-ref="filterForm" method="GET" action="{{ url()->current() }}" @submit.prevent="submitFilter()" class="grid grid-cols-1 items-end gap-2.5 sm:grid-cols-2 md:grid-cols-12">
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
            <a href="{{ $resetFilterUrl }}"
               @click.prevent="resetFilter()"
               class="aui-btn aui-btn-secondary aui-btn-icon-sm"
               title="{{ __('Réinitialiser') }}">
                <i class="fas fa-undo"></i>
            </a>
        </div>
    </form>
</div>
