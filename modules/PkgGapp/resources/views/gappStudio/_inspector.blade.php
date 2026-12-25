<div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center" style="gap: 0.4rem;">
        <span class="font-weight-bold small"><i class="fas fa-book text-info mr-1"></i>{{ __('Guide MetaData') }}</span>
        <span class="badge badge-info text-white" x-text="$store.gappStudio.currentGuide?.scope || '—'"></span>
    </div>
    <button type="button" class="btn btn-xs btn-light border" @click="$store.gappStudio.closeDrawer()" title="{{ __('Fermer le guide') }}">
        <i class="fas fa-times"></i>
    </button>
</div>

<div class="p-3 gapp-guide-drawer-body">
    <template x-if="$store.gappStudio.currentGuide">
        <div>
            <div class="font-weight-bold small text-dark mb-1" x-text="$store.gappStudio.currentGuide.title_fr || $store.gappStudio.currentGuide.name"></div>
            <div class="d-flex justify-content-between align-items-center mb-1">
                <code class="font-weight-bold" style="font-size: 0.88rem;" x-text="$store.gappStudio.currentGuide.name"></code>
                <span class="badge" :class="$store.gappStudio.currentGuide.supported_v3 ? 'badge-success' : 'badge-warning text-dark'"
                      x-text="$store.gappStudio.currentGuide.supported_v3 ? 'Natif V3' : 'Non câblé V3'"></span>
            </div>
            <div class="small text-muted mb-2"
                 x-text="($store.gappStudio.currentGuide.scope || '') + ' · ' + ($store.gappStudio.currentGuide.groupe || '') + ' · ' + ($store.gappStudio.currentGuide.type || '')"></div>
            <p class="small mb-2" x-text="$store.gappStudio.currentGuide.description || '—'"></p>
            <div class="alert alert-light border small py-2 px-2 mb-3">
                <strong>{{ __('Aide saisie :') }}</strong>
                <span x-text="$store.gappStudio.currentGuide.aide_saisie || '—'"></span>
            </div>
            <div class="mb-2" x-show="$store.gappStudio.currentGuide.example_value">
                <div class="small font-weight-bold mb-1">{{ __('Exemple recommandé :') }}</div>
                <pre class="bg-light border p-2 rounded small mb-2" x-text="$store.gappStudio.currentGuide.example_value"></pre>
                <button type="button" class="btn btn-sm btn-outline-info btn-block" @click="$store.gappStudio.applyGuideExample()">
                    <i class="fas fa-magic mr-1"></i>{{ __("Appliquer l'exemple") }}
                </button>
            </div>
        </div>
    </template>
</div>
