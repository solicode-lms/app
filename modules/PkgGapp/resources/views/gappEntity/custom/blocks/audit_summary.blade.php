{{-- Bloc natif Gapp (`custom_blocks`) : Audit Custom & Verrous de l'entité en cours d'édition --}}
<div x-show="mode === 'edit' && editingId"
     x-cloak
     x-data="{
        loading: false,
        loadedId: null,
        audit: null,
        async loadAudit(id) {
            if (!id || id === this.loadedId) return;
            this.loading = true;
            this.loadedId = id;
            try {
                const url = '{{ route('gappEntities.auditSummary', ['id' => '__ID__']) }}'.replace('__ID__', String(id));
                const r = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const d = await r.json().catch(() => ({}));
                this.audit = d.audit || null;
            } finally {
                this.loading = false;
            }
        }
     }"
     x-effect="if (mode === 'edit' && editingId) { loadAudit(editingId); }"
     class="rounded-xl border p-3.5"
     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 text-xs font-semibold" style="color: var(--aui-text);">
            <i class="fas fa-shield-alt" style="color: var(--aui-brand);"></i>
            <span>{{ __('Audit Custom & Verrous Gapp') }}</span>
        </div>
        <div class="flex flex-wrap items-center gap-1.5" x-show="audit">
            <span class="aui-badge aui-badge-neutral aui-tabular" x-text="'Version : ' + (audit?.gapp_version || '—')"></span>
            <span class="aui-badge"
                  :class="(audit?.custom_view_count || 0) > 0 ? 'aui-badge-info' : 'aui-badge-success'"
                  x-text="'Custom View : ' + (audit?.custom_view_count || 0)"></span>
            <span class="aui-badge"
                  :class="(audit?.custom_code_count || 0) > 0 ? 'aui-badge-warning' : 'aui-badge-success'"
                  x-text="'Custom Code : ' + (audit?.custom_code_count || 0)"></span>
            <span class="aui-badge"
                  :class="(audit?.unlocked_count || 0) > 0 ? 'aui-badge-danger' : 'aui-badge-success'"
                  x-text="'Verrous ouverts : ' + (audit?.unlocked_count || 0)"></span>
        </div>
    </div>

    <p class="mt-2 text-xs" style="color: var(--aui-text-muted);" x-show="loading">
        <i class="fas fa-spinner fa-spin mr-1"></i>{{ __('Analyse des fichiers sur disque...') }}
    </p>

    <div class="mt-2.5 grid grid-cols-1 gap-2 md:grid-cols-2" x-show="!loading && audit">
        <template x-if="(audit?.custom_view_files || []).length > 0">
            <div class="rounded-lg border p-2.5 text-xs" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                <span class="mb-1 block font-semibold" style="color: var(--aui-text-secondary);">{{ __('Vues custom détectées') }}</span>
                <ul class="space-y-0.5 font-mono text-[11px]">
                    <template x-for="f in (audit?.custom_view_files || [])" :key="f.path || f">
                        <li x-text="f.path || f"></li>
                    </template>
                </ul>
            </div>
        </template>
        <template x-if="(audit?.custom_code_files || []).length > 0">
            <div class="rounded-lg border p-2.5 text-xs" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                <span class="mb-1 block font-semibold" style="color: var(--aui-text-secondary);">{{ __('Code PHP custom détecté') }}</span>
                <ul class="space-y-0.5 font-mono text-[11px]">
                    <template x-for="f in (audit?.custom_code_files || [])" :key="f.path || f">
                        <li x-text="f.path || f"></li>
                    </template>
                </ul>
            </div>
        </template>
    </div>
</div>
