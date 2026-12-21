@php
    $currentEtat = $etat ?? \Modules\PkgWidgets\Enums\WidgetEtatEnum::DISPONIBLE;
    $currentResult = $result ?? null;
@endphp
@include('PkgWidgets::widget.types._literacy_box', ['literacyBoxBorderClass' => 'border-bottom'])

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
