<div class="card card-outline card-warning mb-0">
    <div class="card-header pr-4">
        <h3 class="card-title mb-0 text-warning">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            {{ $title ?? ($widget->name ?? 'Widget') }}
        </h3>
    </div>
    <div class="card-body py-2">
        <p class="mb-0 small text-muted">
            {{ $errorMessage ?? __('Ce widget ne possède pas encore de handler PHP enregistré.') }}
        </p>
    </div>
</div>
