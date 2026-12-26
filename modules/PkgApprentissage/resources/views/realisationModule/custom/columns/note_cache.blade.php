<div class="space-y-1">
    <template x-if="Number(item.bareme_cache_num || 0) > 0">
        <div class="flex flex-col items-center gap-1 aui-tabular">
            <span class="aui-badge aui-badge-soft" title="{{ __('Note originale') }}" x-text="(item.note_cache ?? 0) + ' / ' + item.bareme_cache"></span>
            <span class="aui-badge aui-badge-info" title="{{ __('Note sur 40') }}" x-text="(item.note_sur_40 ?? 0) + ' / 40'"></span>
            <span class="text-xs font-semibold"
                  :style="'color:' + (Number(item.note_pourcentage || 0) >= 75 ? 'var(--aui-status-success-text)' : (Number(item.note_pourcentage || 0) >= 50 ? 'var(--aui-status-warning-text)' : 'var(--aui-status-danger-text)'))"
                  x-text="(item.note_pourcentage ?? 0) + '%'"></span>
        </div>
    </template>
    <template x-if="Number(item.bareme_cache_num || 0) <= 0">
        <span style="color: var(--aui-text-muted);">—</span>
    </template>
    <template x-if="item.has_missing_evaluations">
        <div class="flex justify-center">
            <span class="aui-badge aui-badge-danger text-[10px]" title="{{ __('Évaluations manquantes') }}">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <span>{{ __('Évaluations manquantes') }}</span>
            </span>
        </div>
    </template>
</div>
