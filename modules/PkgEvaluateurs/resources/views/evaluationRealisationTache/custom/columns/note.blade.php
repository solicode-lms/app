<div class="inline-flex items-baseline gap-1 aui-tabular">
    <span class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.note_fmt ?? '—'"></span>
    <template x-if="item.bareme_fmt !== null && item.bareme_fmt !== undefined">
        <span class="text-xs" style="color: var(--aui-text-muted);" x-text="'/ ' + item.bareme_fmt"></span>
    </template>
</div>
