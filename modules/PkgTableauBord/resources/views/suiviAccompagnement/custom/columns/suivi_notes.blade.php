<div class="d-flex flex-column" style="gap: 2px;">
    <span class="font-weight-bold text-dark"
          x-text="item.diagnostic || '—'"></span>
    <span class="small text-muted"
          x-show="item.constat_accompagnement"
          x-text="item.constat_accompagnement"></span>
</div>
