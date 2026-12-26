@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $summaries = $payload['live_coding_summaries'] ?? [];
@endphp
<div class="flex flex-col">
    @if($canRenderData && !empty($summaries))
        @include('PkgWidgets::widget.types._encadrement_summaries')
    @endif

    @include('PkgWidgets::widget.types.table')
</div>
