<div class="space-y-0.5">
    <div class="text-sm font-semibold">
        <template x-if="item.chapitre_lien">
            <a :href="item.chapitre_lien" target="_blank" rel="noopener" class="hover:underline" style="color: var(--aui-brand);" x-text="item.chapitre_label || '—'"></a>
        </template>
        <template x-if="!item.chapitre_lien">
            <span style="color: var(--aui-text);" x-text="item.chapitre_label || '—'"></span>
        </template>
    </div>
    <div class="text-xs" style="color: var(--aui-text-muted);">
        <strong style="color: var(--aui-text-secondary);">{{ __("Unité d'apprentissage") }} :</strong>
        <span x-text="item.ua_nom || '—'"></span>
    </div>
    <div class="text-xs" style="color: var(--aui-text-muted);" x-show="item.micro_titre">
        <strong style="color: var(--aui-text-secondary);">{{ __('Autoformation') }} :</strong>
        <span x-text="item.micro_titre"></span>
    </div>
    <div class="text-xs" style="color: var(--aui-text-muted);" x-show="item.projet_label">
        <strong style="color: var(--aui-text-secondary);">{{ __('Projet') }} :</strong>
        <span x-text="item.projet_label"></span>
    </div>
</div>
