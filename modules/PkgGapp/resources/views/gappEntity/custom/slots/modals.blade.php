{{-- Slot natif Gapp (`modals`) : Console CLI + Modifications en attente de régénération --}}
<div x-data="{
        open: false,
        running: false,
        command: '',
        output: '',
        success: true,
        pending: @js($initialPendingChanges ?? ['total_changes' => 0, 'groups' => [], 'project_changes' => []]),
        csrf: document.querySelector('meta[name=csrf-token]')?.content || '',
        async refreshPending() {
            const r = await fetch('{{ route('gappEntities.pendingChanges') }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const d = await r.json().catch(() => ({}));
            if (d.pending_changes) {
                this.pending = d.pending_changes;
                window.dispatchEvent(new CustomEvent('gapp-native-pending-updated', { detail: this.pending }));
            }
        },
        async runCli(action, extra = {}) {
            this.open = true;
            this.running = true;
            this.command = 'gapp ' + action;
            this.output = 'Exécution en cours...';
            try {
                const r = await fetch('{{ route('gappEntities.cliAction') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ action, ...extra }),
                });
                const d = await r.json().catch(() => ({}));
                this.success = Boolean(r.ok && d.success !== false);
                this.command = d.command || this.command;
                this.output = [d.output, d.error_output, d.message].filter(Boolean).join('\n') || (this.success ? 'Terminé.' : 'Échec.');
                if (d.pending_changes) {
                    this.pending = d.pending_changes;
                    window.dispatchEvent(new CustomEvent('gapp-native-pending-updated', { detail: this.pending }));
                }
                if (this.success) {
                    window.dispatchEvent(new CustomEvent('gapp:grid-refresh', { detail: { channel: 'gappEntity' } }));
                }
            } finally {
                this.running = false;
            }
        },
        async runMakeCrud(id, name) {
            if (!window.confirm('Lancer gapp make:crud ' + name + ' . ?')) return;
            this.open = true;
            this.running = true;
            this.command = 'gapp make:crud ' + name + ' .';
            this.output = 'Génération en cours...';
            try {
                const url = '{{ route('gappEntities.makeCrud', ['id' => '__ID__']) }}'.replace('__ID__', String(id));
                const r = await fetch(url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                });
                const d = await r.json().catch(() => ({}));
                this.success = Boolean(r.ok && d.success !== false);
                this.command = d.command || this.command;
                this.output = [d.output, d.error_output, d.message].filter(Boolean).join('\n') || (this.success ? 'Terminé.' : 'Échec.');
                if (d.pending_changes) {
                    this.pending = d.pending_changes;
                    window.dispatchEvent(new CustomEvent('gapp-native-pending-updated', { detail: this.pending }));
                }
                if (this.success) {
                    window.dispatchEvent(new CustomEvent('gapp:grid-refresh', { detail: { channel: 'gappEntity' } }));
                }
            } finally {
                this.running = false;
            }
        },
        async revertChange(changeKey) {
            const r = await fetch('{{ route('gappEntities.revertPendingChange') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ change_key: changeKey }),
            });
            const d = await r.json().catch(() => ({}));
            if (d.pending_changes) {
                this.pending = d.pending_changes;
                window.dispatchEvent(new CustomEvent('gapp-native-pending-updated', { detail: this.pending }));
            }
        },
        async generateAllPending() {
            const ids = (this.pending.groups || []).map(g => g.model_id).filter(Boolean);
            if (!ids.length) return;
            await this.runCli('batch', { model_ids: ids, sync_before: false });
        }
     }"
     @gapp-native-open-panel.window="open = true; refreshPending()"
     @gapp-native-cli-action.window="runCli($event.detail.action, $event.detail.extra || {})"
     @gapp-native-make-crud.window="runMakeCrud($event.detail.id, $event.detail.name)"
     x-cloak>
    <div x-show="open"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
         @keydown.escape.window="open = false"
         @click.self="open = false">
        <div class="flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-xl border shadow-xl"
             style="background-color: var(--aui-surface); border-color: var(--aui-border-strong);">
            <div class="flex items-center justify-between border-b px-5 py-3" style="border-color: var(--aui-border);">
                <div class="flex items-center gap-2">
                    <i class="fas fa-terminal" style="color: var(--aui-brand);"></i>
                    <h3 class="text-sm font-semibold" style="color: var(--aui-text);">{{ __('Console Gapp & Modifications en attente') }}</h3>
                    <span class="aui-badge aui-badge-warning aui-tabular"
                          x-show="(pending.total_changes || 0) > 0"
                          x-text="(pending.total_changes || 0) + ' changement(s)'"></span>
                </div>
                <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="open = false">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto p-5">
                {{-- Modifications en attente --}}
                <div class="rounded-lg border p-3.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide" style="color: var(--aui-text-secondary);">
                            {{ __('Modifications YAML non régénérées') }}
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="refreshPending()">
                                <i class="fas fa-redo"></i>
                                <span>{{ __('Actualiser') }}</span>
                            </button>
                            @if(!empty($canExecuteCli))
                                <button type="button"
                                        class="aui-btn aui-btn-primary aui-btn-xs"
                                        x-show="(pending.groups || []).length > 0"
                                        :disabled="running"
                                        @click="generateAllPending()">
                                    <i class="fas fa-cogs"></i>
                                    <span>{{ __('Tout régénérer') }}</span>
                                </button>
                            @endif
                        </div>
                    </div>

                    <template x-if="(pending.groups || []).length === 0 && (pending.project_changes || []).length === 0">
                        <p class="text-xs" style="color: var(--aui-text-muted);">{{ __('Aucune modification YAML en attente de génération.') }}</p>
                    </template>

                    <div class="space-y-2" x-show="(pending.groups || []).length > 0">
                        <template x-for="grp in (pending.groups || [])" :key="grp.group_key">
                            <div class="rounded-lg border p-2.5" style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold" style="color: var(--aui-text);" x-text="grp.package_name + ' :: ' + grp.model_name"></span>
                                    @if(!empty($canExecuteCli))
                                        <button type="button"
                                                class="aui-btn aui-btn-soft aui-btn-xs"
                                                x-show="grp.model_id"
                                                :disabled="running"
                                                @click="runMakeCrud(grp.model_id, grp.model_name)">
                                            <i class="fas fa-play"></i>
                                            <span>make:crud</span>
                                        </button>
                                    @endif
                                </div>
                                <ul class="space-y-1 text-xs">
                                    <template x-for="ch in (grp.changes || [])" :key="ch.change_key">
                                        <li class="flex flex-wrap items-center justify-between gap-2 border-t pt-1" style="border-color: var(--aui-border);">
                                            <div>
                                                <code class="font-semibold" x-text="ch.target_key ? (ch.target_key + '.' + ch.slug) : ch.slug"></code>
                                                <span style="color: var(--aui-text-muted);" x-text="': ' + (ch.old_preview ?? '—') + ' ➔ ' + (ch.new_preview ?? '—')"></span>
                                            </div>
                                            <button type="button"
                                                    class="aui-btn aui-btn-ghost aui-btn-xs"
                                                    x-show="ch.can_revert"
                                                    @click="revertChange(ch.change_key)">
                                                <i class="fas fa-undo"></i>
                                                <span>{{ __('Annuler') }}</span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Console CLI --}}
                <div class="overflow-hidden rounded-lg border" style="border-color: #1e293b; background-color: #020617; color: #e2e8f0;">
                    <div class="flex items-center justify-between border-b px-3 py-2 text-xs" style="border-color: #1e293b; background-color: #0f172a;">
                        <span class="font-mono" x-text="command || 'Prêt'"></span>
                        <span class="aui-badge"
                              :class="running ? 'aui-badge-info' : (success ? 'aui-badge-success' : 'aui-badge-danger')"
                              x-text="running ? 'En cours...' : (success ? 'OK' : 'Erreur')"></span>
                    </div>
                    <pre class="max-h-72 overflow-auto p-3 font-mono text-xs leading-relaxed whitespace-pre-wrap" x-text="output || 'Aucune commande exécutée durant cette session.'"></pre>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t px-5 py-3" style="border-color: var(--aui-border);">
                <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm" @click="open = false">{{ __('Fermer') }}</button>
            </div>
        </div>
    </div>
</div>
