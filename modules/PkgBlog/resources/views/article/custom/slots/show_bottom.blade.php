{{-- Slot silencieux (`custom/slots/show_bottom`) : résumé éditorial en pied de fiche détail --}}
<div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-xs"
     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
    <div class="flex items-center gap-2">
        <i class="fas fa-newspaper" style="color: var(--aui-primary);"></i>
        <span class="font-medium" style="color: var(--aui-text);">{{ __('Synthèse éditoriale') }}</span>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <span class="aui-badge"
              :class="item?.est_publie ? 'aui-badge-success' : 'aui-badge-neutral'"
              x-text="item?.est_publie ? '{{ __('Publié') }}' : '{{ __('Brouillon') }}'"></span>
        <span class="aui-badge aui-badge-info"
              x-text="((item?.tags_items || []).length) + ' {{ __('tag(s)') }}'"></span>
    </div>
</div>
