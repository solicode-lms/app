{{-- Overlay 1 : Tiroir latéral droit d'édition de tâche (<x-ui.drawer>, Zéro Sortie) --}}
<x-ui.drawer name="console-task-drawer" id="console-task-drawer" size="lg" :title="__('Édition de tâche')">
    <x-slot:headerActions>
        <template x-if="drawerTask?.full_edit_url">
            <a :href="drawerTask.full_edit_url"
               target="_blank"
               rel="noopener"
               class="aui-btn aui-btn-ghost aui-btn-xs"
               title="{{ __('Ouvrir la fiche complète en pleine page') }}">
                <i class="fas fa-external-link-alt"></i>
                <span>{{ __('Pleine page') }}</span>
            </a>
        </template>
    </x-slot:headerActions>

    <template x-if="drawerTask">
        <div class="space-y-4 text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="aui-badge aui-badge-info" x-text="drawerTask.etat_nom || drawerTask.etat_code"></span>
                <template x-if="drawerTask.projet_titre">
                    <span class="aui-badge aui-badge-neutral" x-text="drawerTask.projet_titre"></span>
                </template>
            </div>

            <div class="space-y-2 rounded-lg border p-3"
                 style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                <p class="font-semibold uppercase tracking-wide text-[11px]" style="color: var(--aui-text-muted);">
                    {{ __('Actions rapides & Validation') }}
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <template x-if="drawerTask.valider_url">
                        <button type="button"
                                class="aui-btn aui-btn-success-soft aui-btn-sm"
                                @click="postAction(drawerTask.valider_url, { target_code: 'VALIDE_INTERMEDIAIRE', avec_pairs: false }).then(() => $store.activeUi.closeModal('console-task-drawer'))">
                            <i class="fas fa-check"></i>{{ __('Validation intermédiaire') }}
                        </button>
                    </template>
                    <template x-if="drawerTask.valider_url">
                        <button type="button"
                                class="aui-btn aui-btn-primary aui-btn-sm"
                                @click="postAction(drawerTask.valider_url, { target_code: 'APPROVED', avec_pairs: false }).then(() => $store.activeUi.closeModal('console-task-drawer'))">
                            <i class="fas fa-check-circle"></i>{{ __('Valider') }}
                        </button>
                    </template>
                    <template x-if="drawerTask.marquer_accompagne_url">
                        <button type="button"
                                class="aui-btn aui-btn-secondary aui-btn-sm"
                                @click="postAction(drawerTask.marquer_accompagne_url).then(() => $store.activeUi.closeModal('console-task-drawer'))">
                            <i class="fas fa-hands-helping"></i>{{ __('Marquer Traité') }}
                        </button>
                    </template>
                </div>
            </div>

            <template x-if="drawerTask.discussion_context?.can_discuss">
                <div class="rounded-lg border p-3" style="border-color: var(--aui-border);">
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-sm"
                            @click="window.dispatchEvent(new CustomEvent('gapp:open-discussions', { detail: {
                                channel: 'console-discussions',
                                context_type: drawerTask.discussion_context.discussable_type,
                                context_id: drawerTask.discussion_context.discussable_id,
                                discussable_type: drawerTask.discussion_context.discussable_type,
                                discussable_id: drawerTask.discussion_context.discussable_id,
                                title: drawerTask.apprenant_nom + ' — ' + drawerTask.tache_titre
                            } }))">
                        <i class="fas fa-comments"></i>{{ __('Ouvrir la discussion') }}
                    </button>
                </div>
            </template>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-3" style="border-color: var(--aui-border);">
                <template x-if="drawerTask.taches_modal_url">
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-sm"
                            @click="$store.activeUi.closeModal('console-task-drawer'); openAppModal(drawerTask.apprenant_nom + ' — Tâches', drawerTask.taches_modal_url, drawerTask.full_edit_url)">
                        <i class="fas fa-list"></i>{{ __('Voir toutes ses tâches') }}
                    </button>
                </template>
                <button type="button" class="aui-btn aui-btn-ghost aui-btn-sm" @click="$store.activeUi.closeModal('console-task-drawer')">
                    {{ __('Fermer') }}
                </button>
            </div>
        </div>
    </template>
</x-ui.drawer>
