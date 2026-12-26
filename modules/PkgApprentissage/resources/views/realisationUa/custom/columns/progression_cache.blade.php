<div class="space-y-1">
    <x-ui.progression-segments />
    <template x-if="Number(item.bareme_non_evalue_cache || 0) > 0">
        <span class="aui-badge aui-badge-warning aui-tabular" title="{{ __('En attente d\'évaluation') }}">
            <i class="fas fa-hourglass-half"></i>
            <span x-text="'À évaluer : ' + item.bareme_non_evalue_cache + ' Pts'"></span>
        </span>
    </template>
    <p class="text-[11px] leading-snug" style="color: var(--aui-text-muted);" x-show="item.lecture_pedagogique" x-text="item.lecture_pedagogique"></p>
</div>
