<div class="inline-flex items-center gap-1.5">
    <template x-if="item.bareme_num > 0">
        <span class="aui-badge aui-badge-soft aui-tabular font-semibold"
              x-text="(item.note_fmt ?? '—') + ' / ' + item.bareme_num"></span>
    </template>
    <template x-if="item.bareme_num <= 0">
        <span style="color: var(--aui-text-muted);">—</span>
    </template>
    <template x-if="typeof isRowSaving === 'function' && isRowSaving(item.id)">
        <span class="inline-flex items-center gap-1 text-[10px]"
              style="color: var(--aui-brand);"
              title="{{ __('Enregistrement en cours...') }}">
            <i class="fas fa-spinner fa-spin"></i>
        </span>
    </template>
    <template x-if="canInlineEdit(item, 'note') && item.bareme_num > 0">
        <button type="button"
                class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                @click.stop="startInlineEdit(item, 'note')"
                title="{{ __('Saisir la note rapidement') }}"
                aria-label="{{ __('Saisir la note rapidement') }}">
            <i class="fas fa-pen text-[10px]"></i>
        </button>
    </template>
</div>
