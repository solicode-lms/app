@php
    $hasLiteracy = !empty($definitionMetier) || !empty($formuleLabel);
    $majFormatted = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('H:i') : now()->format('H:i');
    $majFull = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
@endphp
<span class="badge badge-light border mr-1" style="opacity: 0.9;" title="{{ __('Dernière mise à jour : :date', ['date' => $majFull]) }}">
    <i class="far fa-clock mr-1"></i>{{ $majFormatted }}
</span>
@if($hasLiteracy)
    <button type="button"
            class="btn btn-tool"
            style="color: {{ $textColor ?? '#ffffff' }};"
            title="{{ __('Définition et formule de calcul') }}"
            data-widget-literacy-btn="1"
            @click.stop="showHelp = !showHelp">
        <i class="fas fa-question-circle"></i>
    </button>
@endif
