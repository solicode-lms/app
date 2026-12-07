@php
    $hasLiteracy = !empty($definitionMetier) || !empty($formuleLabel);
    $majFull = isset($derniereMaj) && $derniereMaj ? $derniereMaj->format('d/m/Y H:i') : now()->format('d/m/Y H:i');
    $currentEtat = $etat ?? \Modules\PkgWidgets\Enums\WidgetEtatEnum::DISPONIBLE;
    $currentResult = $result ?? null;
@endphp
@if($hasLiteracy)
    <div x-show="showHelp" x-cloak class="bg-light border-bottom px-3 py-2 small text-dark" data-widget-literacy-box="1">
        @if(!empty($definitionMetier))
            <div class="mb-1"><strong>{{ __('Définition métier :') }}</strong> {{ $definitionMetier }}</div>
        @endif
        @if(!empty($formuleLabel))
            <div class="mb-1"><strong>{{ __('Formule :') }}</strong> <code>{{ $formuleLabel }}</code></div>
        @endif
        <div class="text-muted"><i class="far fa-clock mr-1"></i>{{ __('Dernière mise à jour : :date', ['date' => $majFull]) }}</div>
    </div>
@endif

@if($currentResult && ($currentEtat === \Modules\PkgWidgets\Enums\WidgetEtatEnum::DONNEE_ANCIENNE || ($currentEtat === \Modules\PkgWidgets\Enums\WidgetEtatEnum::DONNEE_INCOMPLETE && $currentResult->canRenderData())))
    <div class="alert {{ $currentEtat->alertClass() }} mb-0 rounded-0 py-1 px-3 small" data-widget-etat="{{ $currentEtat->value }}">
        <i class="{{ $currentEtat->icon() }} mr-1"></i>
        <strong>{{ $currentEtat->label() }} :</strong> {{ $currentResult->messageEtat }}
    </div>
@elseif($currentResult && !$currentResult->canRenderData())
    <div class="alert {{ $currentEtat->alertClass() }} mb-0 rounded-0 py-3 px-3 small" data-widget-etat="{{ $currentEtat->value }}">
        <div class="d-flex align-items-center">
            <i class="{{ $currentEtat->icon() }} mr-2"></i>
            <div>
                <span class="badge {{ $currentEtat->badgeClass() }} mr-1">{{ $currentEtat->label() }}</span>
                <span>{{ $currentResult->messageEtat }}</span>
            </div>
        </div>
    </div>
@endif
