@php
    $ctxCfg = $filterContextConfig ?? [];
    $canFiliere = (bool) ($ctxCfg['canFilterFiliere'] ?? false);
    $canGroupe = (bool) ($ctxCfg['canFilterGroupe'] ?? false);
    $canApprenant = (bool) ($ctxCfg['canFilterApprenant'] ?? false);
    $canProjet = (bool) ($ctxCfg['canFilterProjet'] ?? false);
    $channelName = $channel ?? 'widgetUtilisateur';
@endphp

<script type="application/json" id="{{ $channelSlug }}-filter-context-config">@json($ctxCfg)</script>

<div class="flex flex-wrap items-center gap-2"
     @gapp:context-filters-reset.window="if ($event.detail?.channel === '{{ $channelName }}') refreshOptions(false, false)"
     @gapp:exit-apprenant-preview.window="if (!$event.detail?.channel || $event.detail.channel === '{{ $channelName }}') { filters.apprenant_id = ''; refreshOptions(false, true, { pin: false }); }"
     @gapp-anonymization-toggled.window="ctxConfig.isAnonymized = Boolean($event.detail?.isAnonymized); if (typeof fetchItems === 'function') fetchItems(false);"
     x-data="{
        ctxConfig: JSON.parse(document.getElementById('{{ $channelSlug }}-filter-context-config').textContent || '{}'),
        async refreshOptions(resetChildren = false, triggerApply = true, applyOptions = {}) {
            if (resetChildren) {
                this.filters.groupe_id = '';
                this.filters.apprenant_id = '';
                this.filters.projet_id = '';
            }
            const params = new URLSearchParams();
            if (this.filters.filiere_id) params.set('filiere_id', this.filters.filiere_id);
            if (this.filters.groupe_id) params.set('groupe_id', this.filters.groupe_id);
            if (this.filters.apprenant_id) params.set('apprenant_id', this.filters.apprenant_id);
            try {
                const next = await window.GappUI.HttpClient.get('{{ route('widgetUtilisateurs.filterContextOptions') }}', Object.fromEntries(params));
                if (next && typeof next === 'object') {
                    this.ctxConfig = next;
                    if (this.filters.groupe_id && !(next.groupes || []).some(g => String(g.id) === String(this.filters.groupe_id))) {
                        this.filters.groupe_id = '';
                    }
                    if (this.filters.apprenant_id && !(next.apprenants || []).some(a => String(a.id) === String(this.filters.apprenant_id))) {
                        this.filters.apprenant_id = '';
                    }
                    if (this.filters.projet_id && !(next.projets || []).some(p => String(p.id) === String(this.filters.projet_id))) {
                        this.filters.projet_id = '';
                    }
                }
            } catch (_) {}
            if (triggerApply) {
                this.applyFilters(applyOptions);
            }
        },
        async onFiliereChange(val) {
            this.filters.filiere_id = val ?? '';
            await this.refreshOptions(true);
        },
        async onGroupeChange(val) {
            this.filters.groupe_id = val ?? '';
            this.filters.apprenant_id = '';
            this.filters.projet_id = '';
            await this.refreshOptions(false);
        },
        async onApprenantChange(val) {
            this.filters.apprenant_id = val ?? '';
            await this.refreshOptions(false, true, { pin: false });
        },
        onProjetChange(val) {
            this.filters.projet_id = val ?? '';
            this.applyFilters();
        },
        togglingAnonymization: false,
        async toggleAnonymization() {
            if (this.togglingAnonymization) return;
            this.togglingAnonymization = true;
            const nextEnabled = !Boolean(this.ctxConfig.isAnonymized);
            try {
                const res = await window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.toggleAnonymization') }}', { enabled: nextEnabled });
                this.ctxConfig.isAnonymized = Boolean(res?.isAnonymized ?? nextEnabled);
                if (typeof window.GappUI?.Notifier?.success === 'function' && res?.message) {
                    window.GappUI.Notifier.success(res.message);
                }
                if (typeof fetchItems === 'function') {
                    fetchItems(false);
                } else {
                    window.location.reload();
                }
            } catch (e) {
                if (typeof window.GappUI?.Notifier?.error === 'function') {
                    window.GappUI.Notifier.error(e?.message || 'Erreur lors du changement de mode');
                }
            } finally {
                this.togglingAnonymization = false;
            }
        }
     }">

    <span class="inline-flex h-8 w-7 items-center justify-center rounded-md text-xs"
          style="background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);"
          title="{{ __('Périmètre d\'analyse') }}">
        <i class="fas fa-sliders-h"></i>
    </span>

    @if($canFiliere)
        <div class="w-44"
             @aui-select-change="onFiliereChange($event.detail.value)">
            <div x-data="auiSelect({
                    options: (ctxConfig.filieres || []).map(o => ({ value: String(o.id), label: o.label })),
                    value: filters.filiere_id || '',
                    placeholder: @js(__('Toutes filières')),
                    searchPlaceholder: @js(__('Filtrer une filière...')),
                    emptyText: @js(__('Aucune filière'))
                 })"
                 x-effect="setOptions(ctxConfig.filieres || []); setValue(filters.filiere_id || '')"
                 @click.outside="close()"
                 @keydown.escape.stop="close()"
                 @keydown.arrow-down.prevent="highlightNext()"
                 @keydown.arrow-up.prevent="highlightPrev()"
                 @keydown.enter.prevent="if (open) selectHighlighted()"
                 class="relative w-full">
                <div @click="toggle()" role="combobox" :aria-expanded="open" aria-label="{{ __('Filière') }}"
                     class="flex min-h-[1.95rem] w-full cursor-pointer items-center justify-between gap-1.5 rounded-lg border px-2.5 py-1 text-xs transition"
                     :style="{ backgroundColor: 'var(--aui-surface)', borderColor: open ? 'var(--aui-brand)' : 'var(--aui-border-strong)', color: 'var(--aui-text)' }">
                    <span class="truncate" :style="!hasSelection ? 'color: var(--aui-text-muted)' : ''" x-text="selectedOption ? selectedOption.label : placeholder"></span>
                    <span class="flex shrink-0 items-center gap-1">
                        <button type="button" x-show="hasSelection" x-cloak @click.stop="clear()" class="opacity-60 hover:opacity-100"><i class="fas fa-times text-[10px]"></i></button>
                        <i class="fas fa-chevron-down text-[10px] opacity-60" :class="open ? 'rotate-180' : ''"></i>
                    </span>
                </div>
                <div x-show="open" x-cloak class="absolute left-0 right-0 mt-1 overflow-hidden rounded-lg border"
                     style="z-index: calc(var(--aui-z-dropdown) + 15); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                    <div class="border-b p-1.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <input x-ref="searchInput" x-model="search" @input="highlightedIndex = 0" type="text" class="aui-input aui-input-sm" :placeholder="searchPlaceholder" autocomplete="off">
                    </div>
                    <ul class="max-h-56 overflow-y-auto py-1">
                        <template x-for="(opt, idx) in filteredOptions" :key="opt.value">
                            <li @click="choose(opt)" @mouseenter="highlightedIndex = idx"
                                class="flex cursor-pointer items-center justify-between px-2.5 py-1.5 text-xs"
                                :style="highlightedIndex === idx ? 'background-color: var(--aui-surface-subtle);' : (isSelected(opt.value) ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);' : '')">
                                <span class="truncate" x-text="opt.label"></span>
                                <i x-show="isSelected(opt.value)" class="fas fa-check text-[10px]" style="color: var(--aui-brand);"></i>
                            </li>
                        </template>
                        <li x-show="filteredOptions.length === 0" class="px-3 py-3 text-center text-xs" style="color: var(--aui-text-muted);" x-text="emptyText"></li>
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if($canGroupe)
        <div class="w-44"
             @aui-select-change="onGroupeChange($event.detail.value)">
            <div x-data="auiSelect({
                    options: (ctxConfig.groupes || []).map(o => ({ value: String(o.id), label: o.label })),
                    value: filters.groupe_id || '',
                    placeholder: @js(__('Toutes cohortes')),
                    searchPlaceholder: @js(__('Filtrer une cohorte...')),
                    emptyText: @js(__('Aucune cohorte'))
                 })"
                 x-effect="setOptions(ctxConfig.groupes || []); setValue(filters.groupe_id || '')"
                 @click.outside="close()"
                 @keydown.escape.stop="close()"
                 @keydown.arrow-down.prevent="highlightNext()"
                 @keydown.arrow-up.prevent="highlightPrev()"
                 @keydown.enter.prevent="if (open) selectHighlighted()"
                 class="relative w-full">
                <div @click="toggle()" role="combobox" :aria-expanded="open" aria-label="{{ __('Cohorte (Groupe)') }}"
                     class="flex min-h-[1.95rem] w-full cursor-pointer items-center justify-between gap-1.5 rounded-lg border px-2.5 py-1 text-xs transition"
                     :style="{ backgroundColor: 'var(--aui-surface)', borderColor: open ? 'var(--aui-brand)' : 'var(--aui-border-strong)', color: 'var(--aui-text)' }">
                    <span class="truncate" :style="!hasSelection ? 'color: var(--aui-text-muted)' : ''" x-text="selectedOption ? selectedOption.label : placeholder"></span>
                    <span class="flex shrink-0 items-center gap-1">
                        <button type="button" x-show="hasSelection" x-cloak @click.stop="clear()" class="opacity-60 hover:opacity-100"><i class="fas fa-times text-[10px]"></i></button>
                        <i class="fas fa-chevron-down text-[10px] opacity-60" :class="open ? 'rotate-180' : ''"></i>
                    </span>
                </div>
                <div x-show="open" x-cloak class="absolute left-0 right-0 mt-1 overflow-hidden rounded-lg border"
                     style="z-index: calc(var(--aui-z-dropdown) + 15); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                    <div class="border-b p-1.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <input x-ref="searchInput" x-model="search" @input="highlightedIndex = 0" type="text" class="aui-input aui-input-sm" :placeholder="searchPlaceholder" autocomplete="off">
                    </div>
                    <ul class="max-h-56 overflow-y-auto py-1">
                        <template x-for="(opt, idx) in filteredOptions" :key="opt.value">
                            <li @click="choose(opt)" @mouseenter="highlightedIndex = idx"
                                class="flex cursor-pointer items-center justify-between px-2.5 py-1.5 text-xs"
                                :style="highlightedIndex === idx ? 'background-color: var(--aui-surface-subtle);' : (isSelected(opt.value) ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);' : '')">
                                <span class="truncate" x-text="opt.label"></span>
                                <i x-show="isSelected(opt.value)" class="fas fa-check text-[10px]" style="color: var(--aui-brand);"></i>
                            </li>
                        </template>
                        <li x-show="filteredOptions.length === 0" class="px-3 py-3 text-center text-xs" style="color: var(--aui-text-muted);" x-text="emptyText"></li>
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if($canApprenant)
        <div class="w-52"
             @aui-select-change="onApprenantChange($event.detail.value)">
            <div x-data="auiSelect({
                    options: (ctxConfig.apprenants || []).map(o => ({ value: String(o.id), label: o.label })),
                    value: filters.apprenant_id || '',
                    placeholder: @js(__('Ma vue (tous)')),
                    searchPlaceholder: @js(__('Filtrer un apprenant...')),
                    emptyText: @js(__('Aucun apprenant'))
                 })"
                 x-effect="setOptions(ctxConfig.apprenants || []); setValue(filters.apprenant_id || '')"
                 @click.outside="close()"
                 @keydown.escape.stop="close()"
                 @keydown.arrow-down.prevent="highlightNext()"
                 @keydown.arrow-up.prevent="highlightPrev()"
                 @keydown.enter.prevent="if (open) selectHighlighted()"
                 class="relative w-full">
                <div @click="toggle()" role="combobox" :aria-expanded="open" aria-label="{{ __('Apprenant') }}"
                     class="flex min-h-[1.95rem] w-full cursor-pointer items-center justify-between gap-1.5 rounded-lg border px-2.5 py-1 text-xs transition"
                     :style="{ backgroundColor: 'var(--aui-surface)', borderColor: open ? 'var(--aui-brand)' : 'var(--aui-border-strong)', color: 'var(--aui-text)' }">
                    <span class="truncate" :style="!hasSelection ? 'color: var(--aui-text-muted)' : ''" x-text="selectedOption ? selectedOption.label : placeholder"></span>
                    <span class="flex shrink-0 items-center gap-1">
                        <button type="button" x-show="hasSelection" x-cloak @click.stop="clear()" class="opacity-60 hover:opacity-100"><i class="fas fa-times text-[10px]"></i></button>
                        <i class="fas fa-chevron-down text-[10px] opacity-60" :class="open ? 'rotate-180' : ''"></i>
                    </span>
                </div>
                <div x-show="open" x-cloak class="absolute left-0 right-0 mt-1 overflow-hidden rounded-lg border"
                     style="z-index: calc(var(--aui-z-dropdown) + 15); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                    <div class="border-b p-1.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <input x-ref="searchInput" x-model="search" @input="highlightedIndex = 0" type="text" class="aui-input aui-input-sm" :placeholder="searchPlaceholder" autocomplete="off">
                    </div>
                    <ul class="max-h-56 overflow-y-auto py-1">
                        <template x-for="(opt, idx) in filteredOptions" :key="opt.value">
                            <li @click="choose(opt)" @mouseenter="highlightedIndex = idx"
                                class="flex cursor-pointer items-center justify-between px-2.5 py-1.5 text-xs"
                                :style="highlightedIndex === idx ? 'background-color: var(--aui-surface-subtle);' : (isSelected(opt.value) ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);' : '')">
                                <span class="truncate" x-text="opt.label"></span>
                                <i x-show="isSelected(opt.value)" class="fas fa-check text-[10px]" style="color: var(--aui-brand);"></i>
                            </li>
                        </template>
                        <li x-show="filteredOptions.length === 0" class="px-3 py-3 text-center text-xs" style="color: var(--aui-text-muted);" x-text="emptyText"></li>
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if($canProjet)
        <div class="w-56"
             @aui-select-change="onProjetChange($event.detail.value)">
            <div x-data="auiSelect({
                    options: (ctxConfig.projets || []).map(o => ({ value: String(o.id), label: o.label })),
                    value: filters.projet_id || '',
                    placeholder: @js(__('Toutes sessions (projets)')),
                    searchPlaceholder: @js(__('Filtrer un projet...')),
                    emptyText: @js(__('Aucun projet'))
                 })"
                 x-effect="setOptions(ctxConfig.projets || []); setValue(filters.projet_id || '')"
                 @click.outside="close()"
                 @keydown.escape.stop="close()"
                 @keydown.arrow-down.prevent="highlightNext()"
                 @keydown.arrow-up.prevent="highlightPrev()"
                 @keydown.enter.prevent="if (open) selectHighlighted()"
                 class="relative w-full">
                <div @click="toggle()" role="combobox" :aria-expanded="open" aria-label="{{ __('Session (Projet)') }}"
                     class="flex min-h-[1.95rem] w-full cursor-pointer items-center justify-between gap-1.5 rounded-lg border px-2.5 py-1 text-xs transition"
                     :style="{ backgroundColor: 'var(--aui-surface)', borderColor: open ? 'var(--aui-brand)' : 'var(--aui-border-strong)', color: 'var(--aui-text)' }">
                    <span class="truncate" :style="!hasSelection ? 'color: var(--aui-text-muted)' : ''" x-text="selectedOption ? selectedOption.label : placeholder"></span>
                    <span class="flex shrink-0 items-center gap-1">
                        <button type="button" x-show="hasSelection" x-cloak @click.stop="clear()" class="opacity-60 hover:opacity-100"><i class="fas fa-times text-[10px]"></i></button>
                        <i class="fas fa-chevron-down text-[10px] opacity-60" :class="open ? 'rotate-180' : ''"></i>
                    </span>
                </div>
                <div x-show="open" x-cloak class="absolute left-0 right-0 mt-1 overflow-hidden rounded-lg border"
                     style="z-index: calc(var(--aui-z-dropdown) + 15); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                    <div class="border-b p-1.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                        <input x-ref="searchInput" x-model="search" @input="highlightedIndex = 0" type="text" class="aui-input aui-input-sm" :placeholder="searchPlaceholder" autocomplete="off">
                    </div>
                    <ul class="max-h-56 overflow-y-auto py-1">
                        <template x-for="(opt, idx) in filteredOptions" :key="opt.value">
                            <li @click="choose(opt)" @mouseenter="highlightedIndex = idx"
                                class="flex cursor-pointer items-center justify-between px-2.5 py-1.5 text-xs"
                                :style="highlightedIndex === idx ? 'background-color: var(--aui-surface-subtle);' : (isSelected(opt.value) ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);' : '')">
                                <span class="truncate" x-text="opt.label"></span>
                                <i x-show="isSelected(opt.value)" class="fas fa-check text-[10px]" style="color: var(--aui-brand);"></i>
                            </li>
                        </template>
                        <li x-show="filteredOptions.length === 0" class="px-3 py-3 text-center text-xs" style="color: var(--aui-text-muted);" x-text="emptyText"></li>
                    </ul>
                </div>
            </div>
        </div>

        <template x-if="ctxConfig.defaultProjetId && String(filters.projet_id) === String(ctxConfig.defaultProjetId)">
            <span class="aui-badge aui-badge-success"
                  data-default-projet-badge="1"
                  :title="'{{ __('Projet actif défini par le formateur') }}'">
                <i class="fas fa-star"></i>{{ __('Projet actif') }}
            </span>
        </template>
        <template x-if="ctxConfig.defaultProjetId && String(filters.projet_id) !== String(ctxConfig.defaultProjetId)">
            <button type="button"
                    class="aui-btn aui-btn-success-soft aui-btn-sm"
                    data-back-to-default-projet="1"
                    @click="onProjetChange(String(ctxConfig.defaultProjetId))"
                    :title="(ctxConfig.defaultProjetLabel || '{{ __('Projet actif') }}')">
                <i class="fas fa-undo"></i>{{ __('Projet actif') }}
            </button>
        </template>
    @endif

    <template x-if="filters.filiere_id && !filters.groupe_id && !filters.projet_id && !filters.apprenant_id">
        <span class="aui-badge aui-badge-info">
            <i class="fas fa-layer-group"></i>{{ __('Filière') }}
        </span>
    </template>

    <template x-if="ctxConfig.canToggleAnonymization">
        <button type="button"
                class="aui-badge cursor-pointer transition"
                :class="ctxConfig.isAnonymized ? 'aui-badge-warning' : 'aui-badge-neutral'"
                :disabled="togglingAnonymization"
                @click="toggleAnonymization()"
                :title="ctxConfig.isAnonymized
                    ? '{{ __('Anonymisation active : cliquer pour afficher les identités') }}'
                    : '{{ __('Anonymisation désactivée : cliquer pour masquer les identités') }}'">
            <i class="fas" :class="ctxConfig.isAnonymized ? 'fa-user-secret' : 'fa-eye'"></i>
            <span x-text="ctxConfig.isAnonymized ? '{{ __('Mode Chercheur Anonymisé : Activé') }}' : '{{ __('Mode Chercheur Anonymisé : Désactivé') }}'"></span>
        </button>
    </template>
</div>
