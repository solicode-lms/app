<div class="flex flex-col items-start gap-0.5 aui-tabular">
    <template x-if="item.note_fmt !== null && item.note_fmt !== undefined">
        <span class="font-semibold text-sm" style="color: var(--aui-text);">
            <span x-text="item.note_fmt"></span>
            <template x-if="item.bareme_note_fmt !== null && item.bareme_note_fmt !== undefined">
                <span style="color: var(--aui-text-muted);"> / <span x-text="item.bareme_note_fmt"></span></span>
            </template>
        </span>
    </template>
    <template x-if="item.projet_note_moyenne_fmt !== null && item.projet_note_moyenne_fmt !== undefined">
        <span class="text-xs" style="color: var(--aui-text-muted);">
            {{ __('Moyenne :') }}
            <span x-text="item.projet_note_moyenne_fmt"></span><template x-if="item.projet_bareme_note_fmt !== null && item.projet_bareme_note_fmt !== undefined"><span> / <span x-text="item.projet_bareme_note_fmt"></span></span></template>
        </span>
    </template>
    <template x-if="(item.note_fmt === null || item.note_fmt === undefined) && (item.projet_note_moyenne_fmt === null || item.projet_note_moyenne_fmt === undefined)">
        <span style="color: var(--aui-text-muted);">—</span>
    </template>
</div>
