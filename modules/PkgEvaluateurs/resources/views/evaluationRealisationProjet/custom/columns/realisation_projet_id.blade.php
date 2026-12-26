<div>
    <span class="aui-badge aui-badge-neutral"
          x-show="item.realisationProjet_label || item.realisationProjet_toString || item.realisationProjet_id"
          x-text="item.realisationProjet_label || item.realisationProjet_toString || item.realisationProjet_id"></span>
    <span x-show="!item.realisationProjet_label && !item.realisationProjet_toString && !item.realisationProjet_id" style="color: var(--aui-text-muted);">—</span>
</div>
