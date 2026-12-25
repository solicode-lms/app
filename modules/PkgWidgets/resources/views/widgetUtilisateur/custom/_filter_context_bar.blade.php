@php
    $ctxCfg = $filterContextConfig ?? [];
    $canFiliere = (bool) ($ctxCfg['canFilterFiliere'] ?? false);
    $canGroupe = (bool) ($ctxCfg['canFilterGroupe'] ?? false);
    $canApprenant = (bool) ($ctxCfg['canFilterApprenant'] ?? false);
    $canProjet = (bool) ($ctxCfg['canFilterProjet'] ?? false);
    $channelName = $channel ?? 'widgetUtilisateur';
@endphp

<script type="application/json" id="{{ $channelSlug }}-filter-context-config">@json($ctxCfg)</script>

<div class="d-flex flex-wrap align-items-center"
     style="gap: 0.35rem;"
     @gapp:context-filters-reset.window="if ($event.detail?.channel === '{{ $channelName }}') refreshOptions(false, false)"
     @gapp:exit-apprenant-preview.window="if (!$event.detail?.channel || $event.detail.channel === '{{ $channelName }}') { filters.apprenant_id = ''; refreshOptions(false, true, { pin: false }); }"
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
        async onFiliereChange() {
            await this.refreshOptions(true);
        },
        async onGroupeChange() {
            this.filters.apprenant_id = '';
            this.filters.projet_id = '';
            await this.refreshOptions(false);
        },
        async onApprenantChange() {
            await this.refreshOptions(false, true, { pin: false });
        },
        onProjetChange() {
            this.applyFilters();
        },
        async resetContext() {
            this.filters.filiere_id = '';
            this.filters.groupe_id = '';
            this.filters.apprenant_id = '';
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

        @if($canApprenant)
            <select class="form-control form-control-sm bg-light border rounded py-0 px-2"
                    style="width: auto; min-width: 170px; max-width: 240px; height: 30px; font-size: 0.82rem;"
                    x-model="filters.apprenant_id"
                    @change="onApprenantChange()"
                    aria-label="{{ __('Apprenant') }}">
                <option value="">{{ __('Ma vue (tous)') }}</option>
                <template x-for="opt in (ctxConfig.apprenants || [])" :key="'app-' + opt.id">
                    <option :value="opt.id" :selected="String(opt.id) === String(filters.apprenant_id)" x-text="opt.label"></option>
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
            <template x-if="ctxConfig.defaultProjetId && String(filters.projet_id) === String(ctxConfig.defaultProjetId)">
                <span class="badge badge-success d-inline-flex align-items-center px-2"
                      data-default-projet-badge="1"
                      style="height: 30px; font-size: 0.76rem;"
                      :title="'{{ __('Projet actif défini par le formateur') }}'">
                    <i class="fas fa-star mr-1"></i>{{ __('Projet actif') }}
                </span>
            </template>
            <template x-if="ctxConfig.defaultProjetId && String(filters.projet_id) !== String(ctxConfig.defaultProjetId)">
                <button type="button"
                        class="btn btn-sm btn-outline-success d-inline-flex align-items-center px-2 py-0"
                        data-back-to-default-projet="1"
                        style="height: 30px; font-size: 0.76rem;"
                        @click="filters.projet_id = String(ctxConfig.defaultProjetId); onProjetChange()"
                        :title="(ctxConfig.defaultProjetLabel || '{{ __('Projet actif') }}')">
                    <i class="fas fa-undo mr-1"></i>{{ __('Projet actif') }}
                </button>
            </template>
        @endif

        <template x-if="filters.filiere_id && !filters.groupe_id && !filters.projet_id && !filters.apprenant_id">
            <span class="badge badge-info d-inline-flex align-items-center px-2" style="height: 30px; font-size: 0.78rem;">
                <i class="fas fa-layer-group mr-1"></i>{{ __('Filière') }}
            </span>
        </template>
    </div>
</div>
