<div class="flex flex-wrap items-center gap-1.5">
    <span class="aui-badge aui-badge-neutral" x-text="item.type_label || item.type || '—'"></span>
    <span class="aui-badge aui-badge-info aui-tabular"
          x-text="(item.proposition_reponses_count ?? 0) + ' ' + ((item.proposition_reponses_count ?? 0) > 1 ? 'propositions' : 'proposition')"></span>
</div>
