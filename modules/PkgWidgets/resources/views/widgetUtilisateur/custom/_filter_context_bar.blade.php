@php
    $ctxCfg = $filterContextConfig ?? [];
    $canFiliere = (bool) ($ctxCfg['canFilterFiliere'] ?? false);
    $canGroupe = (bool) ($ctxCfg['canFilterGroupe'] ?? false);
    $canProjet = (bool) ($ctxCfg['canFilterProjet'] ?? false);
@endphp

<script type="application/json" id="{{ $channelSlug }}-filter-context-config">@json($ctxCfg)</script>

<div class="d-flex flex-wrap align-items-center"
     style="gap: 0.35rem;"
     @gapp:context-filters-reset.window="if ($event.detail?.channel === '{{ $channel }}') refreshOptions(false, false)"
     x-data="{
        ctxConfig: JSON.parse(document.getElementById('{{ $channelSlug }}-filter-context-config').textContent || '{}'),
        async refreshOptions(resetChildren = false, triggerApply = true) {
            if (resetChildren) {
                this.filters.groupe_id = '';
                this.filters.projet_id = '';
            }
            const params = new URLSearchParams();
            if (this.filters.filiere_id) params.set('filiere_id', this.filters.filiere_id);
            if (this.filters.groupe_id) params.set('groupe_id', this.filters.groupe_id);
            try {
                const next = await window.GappUI.HttpClient.get('{{ route('widgetUtilisateurs.filterContextOptions') }}', Object.fromEntries(params));
                if (next && typeof next === 'object') {
                    this.ctxConfig = next;
                    if (this.filters.groupe_id && !(next.groupes || []).some(g => String(g.id) === String(this.filters.groupe_id))) {
                        this.filters.groupe_id = '';
                    }
                    if (this.filters.projet_id && !(next.projets || []).some(p => String(p.id) === String(this.filters.projet_id))) {
                        this.filters.projet_id = '';
                    }
                }
            } catch (_) {}
            if (triggerApply) {
                this.applyFilters();
            }
        },
        async onFiliereChange() {
            await this.refreshOptions(true);
        },
        async onGroupeChange() {
            this.filters.projet_id = '';
            await this.refreshOptions(false);
        },
        onProjetChange() {
            this.applyFilters();
        },
        async resetContext() {
            this.filters.filiere_id = '';
            this.filters.groupe_id = '';
            this.filters.projet_id = '';
            await this.refreshOptions(false);
        }
     }">
    <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
        <span class="text-info small font-weight-bold d-inline-flex align-items-center" style="height: 30px;" title="{{ __('Périmètre d\'analyse') }}">
            <i class="fas fa-sliders-h"></i>
        </span>

        @if($canFiliere)
            <select class="form-control form-control-sm bg-light border rounded py-0 px-2"
                    style="width: auto; min-width: 140px; height: 30px; font-size: 0.82rem;"
                    x-model="filters.filiere_id"
                    @change="onFiliereChange()"
                    aria-label="{{ __('Filière') }}">
                <option value="">{{ __('Toutes filières') }}</option>
                <template x-for="opt in (ctxConfig.filieres || [])" :key="'fil-' + opt.id">
                    <option :value="opt.id" x-text="opt.label"></option>
                </template>
            </select>
        @endif

        @if($canGroupe)
            <select class="form-control form-control-sm bg-light border rounded py-0 px-2"
                    style="width: auto; min-width: 135px; height: 30px; font-size: 0.82rem;"
                    x-model="filters.groupe_id"
                    @change="onGroupeChange()"
                    aria-label="{{ __('Cohorte (Groupe)') }}">
                <option value="">{{ __('Tous groupes') }}</option>
                <template x-for="opt in (ctxConfig.groupes || [])" :key="'grp-' + opt.id">
                    <option :value="opt.id" x-text="opt.label"></option>
                </template>
            </select>
        @endif

        @if($canProjet)
            <select class="form-control form-control-sm bg-light border rounded py-0 px-2"
                    style="width: auto; min-width: 170px; max-width: 240px; height: 30px; font-size: 0.82rem;"
                    x-model="filters.projet_id"
                    @change="onProjetChange()"
                    aria-label="{{ __('Session (Projet)') }}">
                <option value="">{{ __('Tous projets') }}</option>
                <template x-for="opt in (ctxConfig.projets || [])" :key="'prj-' + opt.id">
                    <option :value="opt.id" x-text="opt.label"></option>
                </template>
            </select>
        @endif

        <template x-if="filters.filiere_id && !filters.groupe_id && !filters.projet_id">
            <span class="badge badge-info d-inline-flex align-items-center px-2" style="height: 30px; font-size: 0.78rem;">
                <i class="fas fa-layer-group mr-1"></i>{{ __('Filière') }}
            </span>
        </template>

        <template x-if="filters.filiere_id || filters.groupe_id || filters.projet_id">
            <button type="button"
                    class="btn btn-sm btn-outline-warning d-inline-flex align-items-center justify-content-center"
                    style="height: 30px; width: 30px;"
                    title="{{ __('Réinitialiser le périmètre') }}"
                    @click="resetContext()">
                <i class="fas fa-times"></i>
            </button>
        </template>
    </div>
</div>
