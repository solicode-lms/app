@php
    $ctxCfg = $filterContextConfig ?? [];
    $canFiliere = (bool) ($ctxCfg['canFilterFiliere'] ?? false);
    $canGroupe = (bool) ($ctxCfg['canFilterGroupe'] ?? false);
    $canProjet = (bool) ($ctxCfg['canFilterProjet'] ?? false);
    $canCapture = (bool) ($ctxCfg['canCaptureSnapshot'] ?? false);
    $defaultPeriodeLabel = now()->format('Y-m');
@endphp

<script type="application/json" id="{{ $channelSlug }}-filter-context-config">@json($ctxCfg)</script>

<div class="px-3 py-2 border-bottom bg-light"
     x-data="{
        ctxConfig: JSON.parse(document.getElementById('{{ $channelSlug }}-filter-context-config').textContent || '{}'),
        periodeLabel: '{{ $defaultPeriodeLabel }}',
        capturing: false,
        async refreshOptions(resetChildren = false) {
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
            this.applyFilters();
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
        },
        async captureSnapshots() {
            if (this.capturing) return;
            this.capturing = true;
            try {
                const res = await window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.captureSnapshot') }}', {
                    periode_label: this.periodeLabel || '{{ $defaultPeriodeLabel }}',
                    filiere_id: this.filters.filiere_id || null,
                    groupe_id: this.filters.groupe_id || null,
                    projet_id: this.filters.projet_id || null
                });
                window.GappUI.Notifier.success(res.message || '{{ __('Instantanés capturés avec succès.') }}');
                this.fetchItems(false);
            } catch (e) {
                window.GappUI.Notifier.error(e.message || '{{ __('Erreur lors de la capture des instantanés.') }}');
            } finally {
                this.capturing = false;
            }
        }
     }">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.75rem;">
        <div class="d-flex flex-wrap align-items-center flex-grow-1" style="gap: 0.5rem;">
            <span class="text-xs font-weight-bold text-uppercase text-info mr-1">
                <i class="fas fa-sliders-h mr-1"></i>{{ __('Périmètre d\'analyse') }}
            </span>

            @if($canFiliere)
                <div style="min-width: 190px;">
                    <select class="form-control form-control-sm"
                            x-model="filters.filiere_id"
                            @change="onFiliereChange()"
                            aria-label="{{ __('Filière') }}">
                        <option value="">{{ __('Toutes les filières') }}</option>
                        <template x-for="opt in (ctxConfig.filieres || [])" :key="'fil-' + opt.id">
                            <option :value="opt.id" x-text="opt.label"></option>
                        </template>
                    </select>
                </div>
            @endif

            @if($canGroupe)
                <div style="min-width: 170px;">
                    <select class="form-control form-control-sm"
                            x-model="filters.groupe_id"
                            @change="onGroupeChange()"
                            aria-label="{{ __('Cohorte (Groupe)') }}">
                        <option value="">{{ __('Tous les groupes') }}</option>
                        <template x-for="opt in (ctxConfig.groupes || [])" :key="'grp-' + opt.id">
                            <option :value="opt.id" x-text="opt.label"></option>
                        </template>
                    </select>
                </div>
            @endif

            @if($canProjet)
                <div style="min-width: 210px;">
                    <select class="form-control form-control-sm"
                            x-model="filters.projet_id"
                            @change="onProjetChange()"
                            aria-label="{{ __('Session (Projet)') }}">
                        <option value="">{{ __('Tous les projets') }}</option>
                        <template x-for="opt in (ctxConfig.projets || [])" :key="'prj-' + opt.id">
                            <option :value="opt.id" x-text="opt.label"></option>
                        </template>
                    </select>
                </div>
            @endif

            <template x-if="filters.filiere_id && !filters.groupe_id && !filters.projet_id">
                <span class="badge badge-info py-1 px-2">
                    <i class="fas fa-layer-group mr-1"></i>{{ __('Agrégation Filière (tous groupes & projets)') }}
                </span>
            </template>

            <template x-if="filters.filiere_id || filters.groupe_id || filters.projet_id">
                <button type="button"
                        class="btn btn-xs btn-outline-secondary"
                        @click="resetContext()">
                    <i class="fas fa-times mr-1"></i>{{ __('Réinitialiser périmètre') }}
                </button>
            </template>
        </div>

        @if($canCapture)
            <div class="d-flex align-items-center" style="gap: 0.4rem;">
                <input type="text"
                       class="form-control form-control-sm"
                       style="width: 120px;"
                       x-model="periodeLabel"
                       placeholder="AAAA-MM"
                       title="{{ __('Libellé de période pour la capture Hist-N3 / Hist-N4') }}">
                <button type="button"
                        class="btn btn-sm btn-outline-primary"
                        :disabled="capturing"
                        @click="captureSnapshots()"
                        title="{{ __('Capturer un instantané daté (Hist-N3) et figer les seuils actifs (Hist-N4)') }}">
                    <i class="fas" :class="capturing ? 'fa-spinner fa-spin' : 'fa-camera'"></i>
                    <span class="ml-1 d-none d-md-inline">{{ __('Capturer instantané') }}</span>
                </button>
            </div>
        @endif
    </div>
</div>
