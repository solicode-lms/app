{{-- Modale Livrables (ActiveUI, niveau racine — partagée entre index RealisationTache et modales embarquées) --}}
@php
    $channel = $channel ?? 'realisationTache';
    $channelSlug = $channelSlug ?? \Illuminate\Support\Str::slug($channel, '-');
    $rtLivrablesModalConfig = [
        'channel' => $channel,
        'channelSlug' => $channelSlug,
        'livrablesChannel' => $livrablesChannel ?? ($channel . '.livrablesRealisations'),
        'destroyUrl' => route('livrablesRealisations.destroy', ['livrablesRealisation' => ':id']),
        'permissions' => [
            'create' => (bool) (($livrablesRealisationPermissions['create'] ?? null) ?? ($realisationTachePermissions['createLivrablesRealisation'] ?? false)),
            'edit' => (bool) (($livrablesRealisationPermissions['edit'] ?? null) ?? ($realisationTachePermissions['editLivrablesRealisation'] ?? false)),
            'destroy' => (bool) (($livrablesRealisationPermissions['destroy'] ?? null) ?? ($realisationTachePermissions['destroyLivrablesRealisation'] ?? false)),
        ],
    ];
@endphp
<x-ui.modal
    id="{{ $channelSlug }}-livrables-modal"
    name="{{ $channelSlug }}-livrables"
    :title="__('Livrables de la tâche')"
    size="lg"
    :flush="true"
>
    <div x-data='realisationTacheLivrablesModal(@json($rtLivrablesModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
        <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
            <div class="rounded-lg border p-3.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="mb-1 text-sm font-semibold" style="color: var(--aui-text);" x-text="item?.tache_display_title || item?.tache_titre || '—'"></div>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs" style="color: var(--aui-text-muted);">
                    <span>
                        <i class="fas fa-user mr-1"></i>
                        <strong>{{ __('Apprenant :') }}</strong>
                        <span x-text="item?.apprenant_nom || '—'"></span>
                    </span>
                    <span>
                        <i class="fas fa-project-diagram mr-1"></i>
                        <strong>{{ __('Projet :') }}</strong>
                        <span x-text="item?.projet_titre || '—'"></span>
                    </span>
                </div>
            </div>

            <template x-if="(item?.livrables_visibles || []).length === 0">
                <div class="rounded-lg border py-8 text-center text-sm"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">
                    <i class="fas fa-inbox mb-2 block text-lg opacity-60"></i>
                    <span>{{ __('Aucun livrable attendu pour cette tâche.') }}</span>
                </div>
            </template>

            <ul class="divide-y overflow-hidden rounded-lg border"
                style="border-color: var(--aui-border); background-color: var(--aui-surface);"
                x-show="(item?.livrables_visibles || []).length > 0">
                <template x-for="liv in (item?.livrables_visibles || [])" :key="liv.id">
                    <li class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5">
                        <div class="flex min-w-0 flex-1 items-start gap-2.5">
                            <i :class="liv.icon || 'fas fa-file'" class="mt-0.5 shrink-0 text-sm" style="color: var(--aui-brand);"></i>
                            <div class="min-w-0">
                                <div class="text-sm font-medium" style="color: var(--aui-text);" x-text="liv.titre || '—'"></div>
                                <template x-if="liv.sous_titre">
                                    <div class="text-xs" style="color: var(--aui-text-muted);" x-text="liv.sous_titre"></div>
                                </template>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="aui-badge aui-badge-dot"
                                  :class="liv.manquant ? 'aui-badge-warning' : 'aui-badge-success'"
                                  x-text="liv.manquant ? '{{ __('Manquant') }}' : '{{ __('Déposé') }}'"></span>

                            <template x-if="item?.can_manage_livrables && liv.manquant && permissions.create">
                                <button type="button"
                                        @click="openCreateLivrable(liv)"
                                        class="aui-btn aui-btn-soft aui-btn-xs">
                                    <i class="fas fa-upload"></i>
                                    <span>{{ __('Déposer') }}</span>
                                </button>
                            </template>

                            <template x-if="!liv.manquant && liv.lien">
                                <a :href="liv.lien"
                                   target="_blank"
                                   rel="noopener"
                                   class="aui-btn aui-btn-secondary aui-btn-xs">
                                    <i class="fas fa-external-link-alt"></i>
                                    <span>{{ __('Ouvrir') }}</span>
                                </a>
                            </template>

                            <template x-if="!liv.manquant && liv.dev_url">
                                <a :href="liv.dev_url"
                                   target="_blank"
                                   rel="noopener"
                                   class="aui-btn aui-btn-secondary aui-btn-xs"
                                   title="{{ __('Ouvrir le code dans l’éditeur web VS Code (.dev)') }}">
                                    <i class="fas fa-code"></i>
                                    <span>.dev</span>
                                </a>
                            </template>

                            <template x-if="item?.can_manage_livrables && !liv.manquant && permissions.edit">
                                <button type="button"
                                        @click="openEditLivrable(liv)"
                                        class="aui-btn aui-btn-soft aui-btn-xs"
                                        title="{{ __('Core::msg.edit') }}">
                                    <i class="fas fa-pen"></i>
                                    <span>{{ __('Modifier') }}</span>
                                </button>
                            </template>

                            <template x-if="item?.can_manage_livrables && !liv.manquant && permissions.destroy">
                                <button type="button"
                                        @click="deleteLivrable(liv)"
                                        class="aui-btn aui-btn-danger-soft aui-btn-xs"
                                        title="{{ __('Core::msg.delete') }}">
                                    <i class="fas fa-trash-alt"></i>
                                    <span>{{ __('Supprimer') }}</span>
                                </button>
                            </template>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        <div class="aui-modal-footer justify-between">
            <div>
                <template x-if="item?.livrables_url">
                    <a :href="item.livrables_url" class="aui-btn aui-btn-secondary aui-btn-sm">
                        <i class="fas fa-folder-open"></i>
                        <span>{{ __('Voir tous les livrables du projet') }}</span>
                    </a>
                </template>
            </div>
            <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm" @click="close()">
                <i class="fas fa-times"></i>
                <span>{{ __('Fermer') }}</span>
            </button>
        </div>
    </div>
</x-ui.modal>
