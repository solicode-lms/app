<div class="space-y-1">
    <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.tache_titre || ('#' + (item.realisationTache_id || item.id))"></div>
    <p class="line-clamp-2 text-xs leading-relaxed"
       style="color: var(--aui-text-secondary);"
       x-show="item.tache_description"
       x-text="item.tache_description"></p>
    <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);" x-show="item.evaluateur_label">
        <i class="fas fa-user-check text-[10px]"></i>
        <span>{{ __('Évaluateur') }} :</span>
        <strong style="color: var(--aui-text-secondary);" x-text="item.evaluateur_label"></strong>
    </div>
</div>
