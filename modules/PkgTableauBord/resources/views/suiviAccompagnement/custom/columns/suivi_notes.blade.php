<div class="flex flex-col gap-1">
    <span class="line-clamp-2 text-xs"
          style="color: var(--aui-text);"
          :title="item.diagnostic || ''"
          x-text="item.diagnostic || '—'"></span>
    <span class="line-clamp-2 text-xs italic"
          style="color: var(--aui-text-muted);"
          x-show="item.constat_accompagnement"
          :title="item.constat_accompagnement || ''"
          x-text="item.constat_accompagnement"></span>
</div>
