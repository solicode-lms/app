@php
    $majFormatted = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('H:i') : now()->format('H:i');
    $majFull = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
    $shouldShowTimestamp = $showTimestamp ?? true;
@endphp
@if($shouldShowTimestamp)
    <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[11px] font-medium aui-tabular"
          style="background-color: var(--aui-surface); border-color: var(--aui-border); color: var(--aui-text-muted);"
          title="{{ __('Dernière mise à jour : :date', ['date' => $majFull]) }}">
        <i class="far fa-clock text-[10px]"></i>{{ $majFormatted }}
    </span>
@endif
<button type="button"
        class="aui-btn aui-btn-ghost aui-btn-icon-sm"
        title="{{ __('Guide et informations sur le widget') }}"
        aria-label="{{ __('Guide et informations sur le widget') }}"
        data-widget-literacy-btn="1"
        data-widget-guide-info-btn="1"
        :aria-expanded="showHelp ? 'true' : 'false'"
        @click.stop="showHelp = !showHelp">
    <i class="fas fa-info-circle"></i>
</button>
