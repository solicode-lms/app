<div class="flex flex-col gap-0.5">
    <span class="font-semibold" style="color: var(--aui-text);" x-text="item.titre || '—'"></span>
    <span class="inline-flex items-center gap-1 text-xs aui-tabular"
          style="color: var(--aui-text-muted);"
          x-show="item.date_publication">
        <i class="far fa-calendar-alt text-[11px]"></i>
        <span x-text="item.date_publication"></span>
    </span>
</div>
