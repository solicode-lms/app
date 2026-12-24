<div class="d-flex flex-column" style="gap: 2px;">
    <span class="font-weight-bold text-dark" x-text="item.titre || '—'"></span>
    <small class="text-muted" x-show="item.date_publication">
        <i class="far fa-calendar-alt mr-1"></i>
        <span x-text="item.date_publication"></span>
    </small>
</div>
