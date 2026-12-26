<div class="space-y-1">
    <template x-if="item.bareme_num > 0">
        <span class="aui-badge aui-badge-soft aui-tabular font-semibold"
              x-text="(item.note_fmt ?? '—') + ' / ' + item.bareme_num"></span>
    </template>
    <template x-if="item.bareme_num <= 0">
        <span style="color: var(--aui-text-muted);">—</span>
    </template>
</div>
