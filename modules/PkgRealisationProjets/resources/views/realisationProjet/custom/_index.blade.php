@extends('PkgRealisationProjets::realisationProjet._index')

@section('realisationProjet-index')
@parent
@php
    $rpQuickIsMany = (bool) ($isMany ?? false);
    $rpQuickIsStandalone = !$rpQuickIsMany && empty($contextKey) && !isset($realisationProjet_scope);
    $rpQuickParentChannel = $channel ?? 'realisationProjet';
    $rpQuickParentChannelSlug = \Illuminate\Support\Str::slug($rpQuickParentChannel, '-');
    $rpQuickChildChannel = 'realisationProjet.quickLivrables';
    $rpQuickChildPrefix = 'realisationProjet-quickLivrables';
    $rpQuickLivrables = $livrables ?? collect();
    $rpQuickLivrablesPermissions = $livrablesRealisationPermissions ?? [];
@endphp

@if($rpQuickIsStandalone)
    {{-- Modale rapide Gapp V3 pour gérer les livrables d'une réalisation de projet --}}
    <x-ui.modal
        id="{{ $rpQuickParentChannelSlug }}-quick-livrables-modal"
        name="{{ $rpQuickParentChannelSlug }}-quick-livrables"
        :title="__('Gérer les livrables')"
        size="xl"
        :flush="true"
    >
        <div x-data="realisationProjetQuickLivrablesModal({
                 parentChannel: '{{ $rpQuickParentChannel }}',
                 parentChannelSlug: '{{ $rpQuickParentChannelSlug }}',
                 childChannel: '{{ $rpQuickChildChannel }}'
             })"
             x-cloak
             class="flex min-h-0 flex-1 flex-col">
            <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
                <div class="rounded-lg border p-3.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item?.affectation_label || item?.projet_card?.titre || '—'"></div>
                    <div class="mt-0.5 text-xs" style="color: var(--aui-text-muted);">
                        <i class="fas fa-user mr-1"></i>
                        <strong>{{ __('PkgApprenants::apprenant.singular') }} :</strong>
                        <span x-text="item?.apprenant_label || '—'"></span>
                    </div>
                </div>

                @include('PkgRealisationProjets::livrablesRealisation._index', [
                    'isMany' => true,
                    'channel' => $rpQuickChildChannel,
                    'modalIdPrefix' => $rpQuickChildPrefix,
                    'includeModals' => false,
                    'lockedFields' => ['realisation_projet_id'],
                    'editableFields' => [],
                    'livrables' => $rpQuickLivrables,
                    'realisationProjets' => collect(),
                    'livrablesRealisationPermissions' => $rpQuickLivrablesPermissions,
                ])
            </div>

            <div class="aui-modal-footer justify-end">
                <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Fermer') }}</span>
                </button>
            </div>
        </div>
    </x-ui.modal>

    {{-- Modales sœurs ActiveUI de niveau racine pour le canal isolé quickLivrables --}}
    @include('PkgRealisationProjets::livrablesRealisation._fields', [
        'channel' => $rpQuickChildChannel,
        'modalIdPrefix' => $rpQuickChildPrefix,
        'lockedFields' => ['realisation_projet_id'],
        'editableFields' => [],
        'livrables' => $rpQuickLivrables,
        'realisationProjets' => collect(),
    ])
    @include('PkgRealisationProjets::livrablesRealisation._show', [
        'channel' => $rpQuickChildChannel,
        'modalIdPrefix' => $rpQuickChildPrefix,
    ])

    {{-- Modales sœurs ActiveUI de niveau racine pour les onglets directs Évaluation UA Projet / Prototype --}}
    @can('index-realisationUaProjet')
    @include('PkgApprentissage::realisationUaProjet._fields', [
        'channel' => $rpQuickParentChannel . '.realisationUaProjets',
        'modalIdPrefix' => $rpQuickParentChannelSlug . '-realisationUaProjets',
        'lockedFields' => ['RealisationTache.realisation_projet_id'],
        'editableFields' => [],
        'realisationTaches' => collect(),
        'realisationUas' => $realisationUas ?? collect(),
    ])
    @include('PkgApprentissage::realisationUaProjet._show', [
        'channel' => $rpQuickParentChannel . '.realisationUaProjets',
        'modalIdPrefix' => $rpQuickParentChannelSlug . '-realisationUaProjets',
    ])
    @endcan

    @can('index-realisationUaPrototype')
    @include('PkgApprentissage::realisationUaPrototype._fields', [
        'channel' => $rpQuickParentChannel . '.realisationUaPrototypes',
        'modalIdPrefix' => $rpQuickParentChannelSlug . '-realisationUaPrototypes',
        'lockedFields' => ['RealisationTache.realisation_projet_id'],
        'editableFields' => [],
        'realisationTaches' => collect(),
        'realisationUas' => $realisationUas ?? collect(),
        'reponseQcms' => $reponseQcms ?? collect(),
    ])
    @include('PkgApprentissage::realisationUaPrototype._show', [
        'channel' => $rpQuickParentChannel . '.realisationUaPrototypes',
        'modalIdPrefix' => $rpQuickParentChannelSlug . '-realisationUaPrototypes',
    ])
    @endcan

    @once
    <script>
    window.realisationProjetQuickLivrablesModal = function (cfg = {}) {
        return {
            parentChannel: cfg.parentChannel || 'realisationProjet',
            parentChannelSlug: cfg.parentChannelSlug || 'realisationProjet',
            childChannel: cfg.childChannel || 'realisationProjet.quickLivrables',
            modalEl: null,
            item: null,

            init() {
                this.modalEl = this.$el.closest('[data-gapp-modal], .iziModal');
                if (this.modalEl && window.GappUI?.IziModalAdapter) {
                    window.GappUI.IziModalAdapter.ensureInit(this.modalEl, {
                        title: '{{ __("Gérer les livrables") }}',
                        width: 1050,
                    });

                    this.modalEl.addEventListener('gapp:modal-closed', () => {
                        this.clearChildScope();
                    });
                }

                window.addEventListener('realisation-projet:open-livrables', (event) => {
                    const detail = event.detail || {};
                    if (detail.channel && detail.channel !== this.parentChannel) {
                        return;
                    }
                    this.item = detail.item || null;
                    if (!this.item?.id) {
                        return;
                    }

                    const label = this.item.affectation_label || this.item.projet_card?.titre || `#${this.item.id}`;
                    const scope = { realisation_projet_id: Number(this.item.id) };
                    const scopeLabels = { realisation_projet_id: String(label) };

                    window.__gappLastChildScopes = window.__gappLastChildScopes || {};
                    window.__gappLastChildScopes[this.childChannel] = { scope, scopeLabels };

                    window.dispatchEvent(new CustomEvent('gapp:scope-changed', {
                        detail: {
                            channel: this.childChannel,
                            scope,
                            scopeLabels,
                        },
                    }));

                    if (this.modalEl && window.GappUI?.IziModalAdapter) {
                        window.GappUI.IziModalAdapter.open(this.modalEl, {
                            title: '{{ __("Livrables") }} : ' + label,
                            width: 1050,
                        });
                    }
                });

                const onChildMutated = (event) => {
                    if (event.detail?.channel !== this.childChannel) {
                        return;
                    }
                    const gridRoot = document.getElementById(this.parentChannelSlug + '-crud');
                    const grid = (gridRoot && window.Alpine) ? window.Alpine.$data(gridRoot) : null;
                    if (grid && typeof grid.fetchItems === 'function') {
                        grid.lastVersion = null;
                        grid.fetchItems(false, { silent: true }).catch(() => {});
                    }
                };

                window.addEventListener('gapp:saved', onChildMutated);
                window.addEventListener('gapp:deleted', onChildMutated);
            },

            clearChildScope() {
                window.__gappLastChildScopes = window.__gappLastChildScopes || {};
                window.__gappLastChildScopes[this.childChannel] = { scope: {}, scopeLabels: {} };
                window.dispatchEvent(new CustomEvent('gapp:scope-changed', {
                    detail: {
                        channel: this.childChannel,
                        scope: {},
                        scopeLabels: {},
                    },
                }));
            },

            close() {
                if (this.modalEl && window.GappUI?.IziModalAdapter) {
                    window.GappUI.IziModalAdapter.close(this.modalEl);
                }
            },
        };
    };
    </script>
    @endonce
@endif
@endsection
