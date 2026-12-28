{{-- Bloc natif Gapp (`custom_blocks`) : Guide interactif + sélecteur rapide de cible pour GappAppliedDirective --}}
<div x-data="{
        meta: null,
        loading: false,
        lastKey: '',
        csrf: document.querySelector('meta[name=csrf-token]')?.content || '',
        async fetchMeta(force = false) {
            const key = [form.scope, form.gapp_entity_id, form.target_key, form.catalogue_directive_id].join('|');
            if (!force && key === this.lastKey) return;
            this.lastKey = key;
            if (!form.catalogue_directive_id && !form.gapp_entity_id) {
                this.meta = null;
                window.dispatchEvent(new CustomEvent('gapp-directive-meta-loaded', { detail: { channel: '{{ $channel }}', meta: null } }));
                return;
            }
            this.loading = true;
            try {
                const r = await fetch('{{ route('gappAppliedDirectives.dataCalcul') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({
                        __handler: 'resolve_directive_meta',
                        scope: form.scope,
                        gapp_entity_id: form.gapp_entity_id,
                        target_key: form.target_key,
                        catalogue_directive_id: form.catalogue_directive_id,
                    }),
                });
                const d = await r.json().catch(() => ({}));
                const entity = d.entity || {};
                if (entity.scope && entity.__directive_meta?.found) {
                    form.scope = entity.scope;
                }
                this.meta = entity.__directive_meta || null;
                window.dispatchEvent(new CustomEvent('gapp-directive-meta-loaded', { detail: { channel: '{{ $channel }}', meta: this.meta } }));
            } finally {
                this.loading = false;
            }
        },
        applyExample() {
            if (!this.meta || this.meta.example_value === null || this.meta.example_value === undefined) return;
            form.value = typeof this.meta.example_value === 'string'
                ? this.meta.example_value
                : JSON.stringify(this.meta.example_value, null, 2);
            markBulkField('value');
        }
     }"
     x-effect="fetchMeta()"
     @gapp-directive-context-changed.window="if ($event.detail?.channel === '{{ $channel }}') { fetchMeta(true); }"
     class="rounded-xl border p-3.5"
     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 text-xs font-semibold" style="color: var(--aui-text);">
            <i class="fas fa-book-open" style="color: var(--aui-brand);"></i>
            <span x-text="meta?.found ? (meta.slug + ' — ' + meta.title_fr) : '{{ __('Guide de Directive Gapp') }}'"></span>
        </div>
        <div class="flex items-center gap-1.5" x-show="meta?.found" x-cloak>
            <span class="aui-badge aui-badge-neutral" x-text="meta?.type || 'String'"></span>
            <span class="aui-badge"
                  :class="meta?.is_implemented ? 'aui-badge-success' : 'aui-badge-warning'"
                  x-text="meta?.is_implemented ? '{{ __('Implémenté') }}' : '{{ __("N'est pas implémenté") }}'"></span>
            <button type="button"
                    class="aui-btn aui-btn-soft aui-btn-xs"
                    x-show="meta?.example_value !== null && meta?.example_value !== undefined"
                    @click="applyExample()">
                <i class="fas fa-magic"></i>
                <span>{{ __("Appliquer l'exemple") }}</span>
            </button>
        </div>
    </div>

    <p class="mt-1.5 text-xs" style="color: var(--aui-text-secondary);"
       x-text="meta?.found ? (meta.description || '—') : '{{ __('Sélectionnez une directive du catalogue pour afficher son guide et ses valeurs contextuelles.') }}'"></p>

    {{-- Sélecteur rapide de colonne/relation pour les portées attribute et relation --}}
    <div class="mt-2.5" x-show="(meta?.target_options || []).length > 0" x-cloak>
        <span class="mb-1 block text-[11px] font-semibold" style="color: var(--aui-text-muted);">
            {{ __('Cibles disponibles sur l\'entité :') }}
        </span>
        <div class="flex max-h-24 flex-wrap gap-1 overflow-y-auto">
            <template x-for="opt in (meta?.target_options || [])" :key="opt.value">
                <button type="button"
                        class="aui-btn aui-btn-xs"
                        :class="String(form.target_key) === String(opt.value) ? 'aui-btn-primary' : 'aui-btn-secondary'"
                        @click="form.target_key = opt.value; markBulkField('target_key'); fetchMeta(true)"
                        x-text="opt.label"></button>
            </template>
        </div>
    </div>
</div>
