<div class="text-xs">
    <template x-if="item.criteres_html">
        <div class="space-y-1 leading-relaxed" style="color: var(--aui-text-secondary);" x-html="item.criteres_html"></div>
    </template>
    <template x-if="!item.criteres_html">
        <em style="color: var(--aui-text-muted);">{{ __('Aucun critère défini pour ce projet.') }}</em>
    </template>
    <template x-if="(item.livrables_realises || []).length > 0">
        <div class="mt-2 border-t pt-2 space-y-1" style="border-color: var(--aui-border);">
            <div class="font-medium" style="color: var(--aui-text-muted);"><i class="fas fa-file-alt mr-1"></i>{{ __('Livrables soumis :') }}</div>
            <template x-for="liv in item.livrables_realises" :key="'liv-' + liv.id">
                <div class="truncate">
                    <template x-if="liv.lien">
                        <a :href="liv.lien" target="_blank" rel="noopener" class="hover:underline" style="color: var(--aui-brand);" x-text="liv.titre"></a>
                    </template>
                    <template x-if="!liv.lien">
                        <span x-text="liv.titre"></span>
                    </template>
                </div>
            </template>
        </div>
    </template>
</div>
