<div class="space-y-1">
    <div class="text-sm font-semibold">
        <template x-if="item.lien_livrable">
            <a :href="item.lien_livrable" target="_blank" rel="noopener" class="hover:underline" style="color: var(--aui-brand);" x-text="item.micro_label || item.microCompetence_titre || '—'"></a>
        </template>
        <template x-if="!item.lien_livrable">
            <span style="color: var(--aui-text);" x-text="item.micro_label || item.microCompetence_titre || '—'"></span>
        </template>
    </div>
    <div class="text-xs" style="color: var(--aui-text-muted);" x-show="item.competence_label || item.module_label">
        <span x-text="item.competence_label"></span>
        <template x-if="item.competence_label && item.module_label"><span> · </span></template>
        <span x-text="item.module_label"></span>
    </div>
    <p class="text-xs leading-relaxed" style="color: var(--aui-text-secondary);" x-show="item.lecture_pedagogique" x-text="item.lecture_pedagogique"></p>
    <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);">
        <i class="fas fa-user text-[10px]"></i>
        <span>{{ __('Apprenant') }} :</span>
        <strong style="color: var(--aui-text-secondary);" x-text="item.apprenant_label || item.apprenant_nom || '—'"></strong>
    </div>
</div>
