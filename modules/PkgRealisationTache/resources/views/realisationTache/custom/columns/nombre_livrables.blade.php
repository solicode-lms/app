<div class="min-w-[180px] max-w-[280px] whitespace-normal">
    <template x-if="(item.livrables_visibles || []).length === 0">
        <span class="text-xs" style="color: var(--aui-text-muted);" title="{{ __('Aucun livrable attendu.') }}">—</span>
    </template>

    <div class="flex flex-wrap items-center gap-1.5"
         data-aui-livrables-pills
         x-show="(item.livrables_visibles || []).length > 0">
        <template x-for="liv in (item.livrables_visibles || [])" :key="liv.id">
            <div class="inline-flex flex-wrap items-center gap-1">
                <template x-if="!liv.manquant && liv.lien">
                    <a :href="liv.lien"
                       target="_blank"
                       rel="noopener"
                       class="aui-deliverable-pill"
                       :title="liv.sous_titre ? (liv.titre + ' — ' + liv.sous_titre) : (liv.titre || '')">
                        <i :class="liv.icon || 'fas fa-file-alt'"
                           class="shrink-0 text-[11px]"
                           style="color: var(--aui-status-success-text);"></i>
                        <span class="truncate" x-text="liv.titre || '—'"></span>
                    </a>
                </template>
                <template x-if="!liv.manquant && !liv.lien">
                    <span class="aui-deliverable-pill"
                          :title="liv.sous_titre || liv.titre || ''">
                        <i :class="liv.icon || 'fas fa-check-circle'"
                           class="shrink-0 text-[11px]"
                           style="color: var(--aui-status-success-text);"></i>
                        <span class="truncate" x-text="liv.titre || '—'"></span>
                    </span>
                </template>
                <template x-if="liv.manquant">
                    <span class="aui-deliverable-pill aui-deliverable-pill-warning"
                          :title="(liv.titre || '') + ' ({{ __('Manquant') }})'">
                        <i class="fas fa-exclamation-circle shrink-0 text-[11px]"></i>
                        <span class="truncate" x-text="liv.titre || '{{ __('Manquant') }}'"></span>
                    </span>
                </template>
                <template x-if="!liv.manquant && liv.dev_url">
                    <a :href="liv.dev_url"
                       target="_blank"
                       rel="noopener"
                       class="aui-deliverable-pill aui-deliverable-pill-code"
                       title="{{ __('Ouvrir le code dans l’éditeur web VS Code (.dev)') }}">
                        <i class="fas fa-code text-[10px]"></i>
                        <span>.dev</span>
                    </a>
                </template>
            </div>
        </template>
    </div>
</div>
