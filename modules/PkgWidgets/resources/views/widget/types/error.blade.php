<div class="aui-card overflow-hidden" style="border-top: 3px solid var(--aui-status-warning);" x-data="{ showHelp: false }">
    <div class="aui-card-header pr-11" style="background-color: var(--aui-status-warning-soft);">
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs"
                  style="background-color: var(--aui-surface); color: var(--aui-status-warning-text);">
                <i class="fas fa-exclamation-triangle"></i>
            </span>
            <h3 class="truncate text-sm font-semibold" style="color: var(--aui-status-warning-text);">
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
