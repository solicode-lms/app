@php
    $isSmallBox = (bool) ($isSmallBox ?? false);
    $majFormatted = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('H:i') : now()->format('H:i');
    $majFull = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
@endphp
<span class="badge badge-light border mr-1" style="opacity: 0.9;" title="{{ __('Dernière mise à jour : :date', ['date' => $majFull]) }}">
    <i class="far fa-clock mr-1"></i>{{ $majFormatted }}
</span>
<button type="button"
        class="{{ $isSmallBox ? 'btn btn-xs btn-link p-0 ml-1' : 'btn btn-tool' }}"
        style="color: {{ $textColor ?? '#ffffff' }};"
        title="{{ __('Guide et informations sur le widget') }}"
        aria-label="{{ __('Guide et informations sur le widget') }}"
        data-widget-literacy-btn="1"
        data-widget-guide-info-btn="1"
        :aria-expanded="showHelp ? 'true' : 'false'"
        @click.stop="showHelp = !showHelp">
    <i class="fas fa-info-circle"></i>
    @if(!$isSmallBox)
        <span class="d-none d-xl-inline small ml-1">{{ __('Guide') }}</span>
    @endif
</button>
