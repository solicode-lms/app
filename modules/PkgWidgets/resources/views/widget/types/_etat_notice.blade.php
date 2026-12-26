@php
    $currentEtat = $etat ?? \Modules\PkgWidgets\Enums\WidgetEtatEnum::DISPONIBLE;
    $currentResult = $result ?? null;
    $etatTone = $currentEtat->tone();
@endphp
@include('PkgWidgets::widget.types._literacy_box', ['literacyBoxBorderClass' => 'border-b'])

@if($currentResult && ($currentEtat === \Modules\PkgWidgets\Enums\WidgetEtatEnum::DONNEE_ANCIENNE || ($currentEtat === \Modules\PkgWidgets\Enums\WidgetEtatEnum::DONNEE_INCOMPLETE && $currentResult->canRenderData())))
    <div class="border-b px-3.5 py-2 text-xs"
         style="background-color: var(--aui-status-{{ $etatTone }}-soft); border-color: var(--aui-status-{{ $etatTone }}-border); color: var(--aui-status-{{ $etatTone }}-text);"
         data-widget-etat="{{ $currentEtat->value }}">
        <i class="{{ $currentEtat->icon() }} mr-1"></i>
        <strong>{{ $currentEtat->label() }} :</strong> {{ $currentResult->messageEtat }}
    </div>
@elseif($currentResult && !$currentResult->canRenderData())
    <div class="flex items-center gap-2 px-3.5 py-3 text-xs"
         style="background-color: var(--aui-status-{{ $etatTone }}-soft); color: var(--aui-status-{{ $etatTone }}-text);"
         data-widget-etat="{{ $currentEtat->value }}">
        <i class="{{ $currentEtat->icon() }}"></i>
        <span class="aui-badge {{ $currentEtat->badgeClass() }}">{{ $currentEtat->label() }}</span>
        <span>{{ $currentResult->messageEtat }}</span>
    </div>
@endif
