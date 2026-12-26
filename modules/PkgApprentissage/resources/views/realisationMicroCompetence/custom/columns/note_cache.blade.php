<div>
    <span class="aui-badge aui-badge-info aui-tabular"
          x-show="Number(item.bareme_cache_num || 0) > 0"
          x-text="(item.note_cache ?? 0) + ' / ' + item.bareme_cache"></span>
    <span x-show="Number(item.bareme_cache_num || 0) <= 0" style="color: var(--aui-text-muted);">—</span>
</div>
