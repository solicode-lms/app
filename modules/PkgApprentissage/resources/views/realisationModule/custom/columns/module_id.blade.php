<div class="space-y-1">
    <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.module_label || item.module_code || '—'"></div>
    <p class="text-xs leading-relaxed"
       style="color: var(--aui-text-secondary);"
       x-show="item.lecture_pedagogique"
       x-text="item.lecture_pedagogique"></p>
    <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);">
        <i class="fas fa-user text-[10px]"></i>
        <span>{{ __('Apprenant') }} :</span>
        <strong style="color: var(--aui-text-secondary);" x-text="item.apprenant_label || item.apprenant_nom || '—'"></strong>
    </div>
</div>
