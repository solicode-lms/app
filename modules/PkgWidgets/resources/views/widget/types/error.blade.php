<div class="aui-widget-card" data-syscolor="orange" x-data="{ showHelp: false }">
    <div class="aui-widget-header pr-11">
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <span class="aui-widget-icon h-7 w-7 text-xs">
                <i class="fas fa-exclamation-triangle"></i>
            </span>
            <h3 class="whitespace-normal break-words text-sm font-semibold leading-snug" style="color: var(--aui-status-warning-text);">
                {{ $title ?? ($widget->name ?? 'Widget') }}
            </h3>
        </div>
        <div class="flex shrink-0 items-center gap-1">
            @include('PkgWidgets::widget.types._data_literacy_header')
        </div>
    </div>
    @include('PkgWidgets::widget.types._literacy_box', ['literacyBoxBorderClass' => 'border-b'])
    <div class="aui-card-body py-3">
        <p class="text-xs" style="color: var(--aui-text-muted);">
            {{ $errorMessage ?? __('Ce widget ne possède pas encore de handler PHP enregistré.') }}
        </p>
    </div>
</div>
