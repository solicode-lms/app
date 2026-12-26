<div>
    <span class="aui-badge aui-badge-neutral"
          x-show="item.evaluateur_label || item.evaluateur_toString || item.evaluateur_nom"
          x-text="item.evaluateur_label || item.evaluateur_toString || item.evaluateur_nom"></span>
    <span x-show="!item.evaluateur_label && !item.evaluateur_toString && !item.evaluateur_nom" style="color: var(--aui-text-muted);">—</span>
</div>
