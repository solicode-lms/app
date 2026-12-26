<div>
    <template x-if="(item.livrables_realises || []).length === 0 && (item.livrables_manquants || []).length === 0">
        <span class="text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun livrable attendu.') }}</span>
    </template>
    <ul class="space-y-1 text-xs" x-show="(item.livrables_realises || []).length > 0 || (item.livrables_manquants || []).length > 0">
        <template x-for="liv in (item.livrables_realises || [])" :key="'r-' + liv.id">
            <li class="truncate">
                <template x-if="liv.lien">
                    <a :href="liv.lien" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 font-medium hover:underline"
                       style="color: var(--aui-brand);">
                        <i :class="liv.icon"></i>
                        <span x-text="liv.titre"></span>
                    </a>
                </template>
                <template x-if="!liv.lien">
                    <span class="inline-flex items-center gap-1.5" style="color: var(--aui-text);">
                        <i :class="liv.icon"></i>
                        <span x-text="liv.titre"></span>
                    </span>
                </template>
                <span class="block pl-5 text-[11px]" style="color: var(--aui-text-muted);" x-show="liv.sous_titre" x-text="'— ' + liv.sous_titre"></span>
            </li>
        </template>
        <template x-for="liv in (item.livrables_manquants || [])" :key="'m-' + liv.id">
            <li class="truncate" style="color: var(--aui-status-danger-text);">
                <span class="inline-flex items-center gap-1.5">
                    <i :class="liv.icon"></i>
                    <span x-text="liv.titre"></span>
                </span>
                <span class="block pl-5 text-[11px]" style="color: var(--aui-text-muted);">— {{ __('Livrable non soumis') }}</span>
            </li>
        </template>
    </ul>
</div>
