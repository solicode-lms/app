<div class="d-flex flex-column" style="gap: 3px;">
    <span class="text-dark small"
          style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
          :title="item.diagnostic || ''"
          x-text="item.diagnostic || '—'"></span>
    <span class="small text-muted font-italic"
          style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
          x-show="item.constat_accompagnement"
          :title="item.constat_accompagnement || ''"
          x-text="item.constat_accompagnement"></span>
</div>
