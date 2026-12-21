<div class="card card-outline card-warning mb-0" x-data="{ showHelp: false }">
    <div class="card-header pr-4 d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.4rem;">
        <h3 class="card-title mb-0 text-warning">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            {{ $title ?? ($widget->name ?? 'Widget') }}
        </h3>
        <div class="card-tools d-flex align-items-center">
            @include('PkgWidgets::widget.types._data_literacy_header', ['textColor' => '#212529'])
        </div>
    </div>
    @include('PkgWidgets::widget.types._literacy_box', ['literacyBoxBorderClass' => 'border-bottom'])
    <div class="card-body py-2">
        <p class="mb-0 small text-muted">
            {{ $errorMessage ?? __('Ce widget ne possède pas encore de handler PHP enregistré.') }}
        </p>
    </div>
</div>
