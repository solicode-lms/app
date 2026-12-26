<div class="flex flex-col gap-1">
    <div class="flex flex-wrap items-center gap-1.5">
        <span class="aui-badge aui-badge-neutral font-mono"
              x-show="item.uniteApprentissage_code"
              x-text="item.uniteApprentissage_code"></span>
        <span class="text-sm font-semibold" style="color: var(--aui-text);"
              x-text="item.uniteApprentissage_nom || item.uniteApprentissage_toString || item.uniteApprentissage_code || '—'"></span>
    </div>
    <div class="flex flex-wrap items-center gap-1 text-xs">
        <span class="aui-badge aui-badge-brand aui-tabular"
              x-text="'Prototype : ' + (item.bareme_evaluation_prototype ?? 0)"></span>
        <span class="aui-badge aui-badge-info aui-tabular"
              x-text="'Projet : ' + (item.bareme_evaluation_projet ?? 0)"></span>
        <span class="aui-badge aui-badge-neutral aui-tabular"
              x-text="'Total : ' + (Number(item.bareme_evaluation_prototype || 0) + Number(item.bareme_evaluation_projet || 0))"></span>
    </div>
</div>
