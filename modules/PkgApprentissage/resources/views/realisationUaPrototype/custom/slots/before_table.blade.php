@php
    $resolvedUaType = $uaType ?? 'prototype';
    $repartirUrlTemplate = \Illuminate\Support\Facades\Route::has('realisationTaches.repartirNoteUa')
        ? route('realisationTaches.repartirNoteUa', ['realisationTache' => '__RT_ID__'])
        : '';
@endphp

@if(($isMany ?? false) && $repartirUrlTemplate !== '')
<div x-show="isMany && scope?.realisation_tache_id"
     x-cloak
     data-aui-ua-global-note-bar
     x-data="gappUaGlobalNoteBar({
         channel: @js($channel),
         uaType: @js($resolvedUaType),
         repartirUrlTemplate: @js($repartirUrlTemplate)
     })"
     class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 text-xs"
     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
    <div class="flex flex-wrap items-center gap-2.5">
        <span class="font-semibold" style="color: var(--aui-text);">
            <i class="fas fa-sliders-h mr-1.5" style="color: var(--aui-brand);"></i>
            {{ $resolvedUaType === 'projet' ? __('Évaluation UA Projet') : __('Évaluation UA Prototype / Live Coding') }}
        </span>
        <span class="aui-badge aui-badge-brand aui-tabular font-semibold"
              x-text="'Total : ' + totalNoteFormatted + ' / ' + totalBaremeFormatted"></span>
        <span x-show="grid?.jobProgress?.active"
              x-cloak
              data-aui-ua-job-progress
              class="aui-badge aui-badge-info aui-tabular">
            <i class="fas fa-spinner fa-spin mr-1 text-[10px]"></i>
            <span x-text="grid?.jobProgress?.label || '{{ __('Traitement en cours...') }}'"></span>
            <span class="ml-1" x-show="(grid?.jobProgress?.progress || 0) > 0" x-text="(grid?.jobProgress?.progress || 0) + '%'"></span>
        </span>
    </div>

    <template x-if="permissions?.edit">
        <form class="flex flex-wrap items-center gap-2" @submit.prevent="distributeGlobalNote($data)">
            <label class="text-[11px] font-medium" style="color: var(--aui-text-secondary);">
                {{ __('Note globale à répartir :') }}
            </label>
            <input type="number"
                   step="0.25"
                   min="0"
                   :max="totalBareme > 0 ? totalBareme : null"
                   x-model="globalNoteDraft"
                   class="aui-input aui-input-sm aui-tabular w-28"
                   :placeholder="totalBareme > 0 ? ('0 - ' + totalBaremeFormatted) : 'Note'"
                   :disabled="submitting || totalBareme <= 0">
            <button type="submit"
                    class="aui-btn aui-btn-primary aui-btn-sm"
                    :disabled="submitting || totalBareme <= 0">
                <i class="fas fa-spinner fa-spin" x-show="submitting" x-cloak></i>
                <i class="fas fa-balance-scale" x-show="!submitting"></i>
                <span>{{ __('Répartir sur les UA') }}</span>
            </button>
        </form>
    </template>
</div>

@once
<script>
window.gappUaGlobalNoteBar = function (cfg = {}) {
    return {
        channel: cfg.channel || '',
        uaType: cfg.uaType || 'prototype',
        repartirUrlTemplate: cfg.repartirUrlTemplate || '',
        globalNoteDraft: '',
        submitting: false,

        get grid() {
            const crudEl = this.$el?.closest('.crud');
            return (crudEl && window.Alpine) ? window.Alpine.$data(crudEl) : null;
        },

        get totalBareme() {
            const list = Array.isArray(this.grid?.items) ? this.grid.items : [];
            return list.reduce((acc, row) => acc + Math.max(0, Number(row?.bareme_num ?? row?.bareme ?? 0)), 0);
        },

        get totalNote() {
            const list = Array.isArray(this.grid?.items) ? this.grid.items : [];
            return list.reduce((acc, row) => {
                if (row?.note === null || row?.note === undefined || row?.note === '') return acc;
                return acc + Math.max(0, Number(row.note));
            }, 0);
        },

        get totalBaremeFormatted() {
            return this.totalBareme.toFixed(2).replace(/\.00$/, '');
        },

        get totalNoteFormatted() {
            const list = Array.isArray(this.grid?.items) ? this.grid.items : [];
            const hasAny = list.some((row) => row?.note !== null && row?.note !== undefined && row?.note !== '');
            return hasAny ? this.totalNote.toFixed(2) : '—';
        },

        init() {
            const syncDraftFromGrid = () => {
                const list = Array.isArray(this.grid?.items) ? this.grid.items : [];
                const hasAny = list.some((row) => row?.note !== null && row?.note !== undefined && row?.note !== '');
                this.globalNoteDraft = hasAny ? String(Number(this.totalNote.toFixed(2))) : '';
            };

            this.$watch(() => this.grid?.items, syncDraftFromGrid);

            window.addEventListener('gapp:saved', (event) => {
                if (event.detail?.channel !== this.channel) return;
                if (event.detail?.traitement_token) return;
                const rtId = this.grid?.scope?.realisation_tache_id;
                if (!rtId) return;
                const parentChannel = this.channel.replace(/\.(realisationUaPrototypes|realisationUaProjets)$/, '');
                window.dispatchEvent(new CustomEvent('gapp:parent-note-synced', {
                    detail: {
                        channel: parentChannel,
                        id: Number(rtId),
                    },
                }));
            });
        },

        async distributeGlobalNote(gridData) {
            const rtId = gridData?.scope?.realisation_tache_id;
            if (!rtId || !this.repartirUrlTemplate || !window.GappUI?.HttpClient) return;

            this.submitting = true;
            try {
                const url = this.repartirUrlTemplate.replace('__RT_ID__', String(rtId));
                const payload = {
                    note: this.globalNoteDraft === '' ? null : Number(this.globalNoteDraft),
                    ua_type: this.uaType,
                };
                const res = await window.GappUI.HttpClient.post(url, payload);
                window.GappUI?.Notifier?.success(res?.message || 'Note répartie sur les UA.');

                if (typeof gridData.fetchItems === 'function') {
                    gridData.lastVersion = null;
                    await gridData.fetchItems(false, { silent: true });
                }

                const parentChannel = this.channel.replace(/\.(realisationUaPrototypes|realisationUaProjets)$/, '');
                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: {
                        entity: 'realisationTache',
                        channel: parentChannel,
                        id: Number(rtId),
                    },
                }));
                window.dispatchEvent(new CustomEvent('gapp:parent-note-synced', {
                    detail: {
                        channel: parentChannel,
                        id: Number(rtId),
                    },
                }));
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || 'Erreur lors de la répartition de la note.');
            } finally {
                this.submitting = false;
            }
        },
    };
};
</script>
@endonce
@endif
