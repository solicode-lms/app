@if(!($isMany ?? false))
<div class="flex flex-wrap items-center gap-3 w-full">
    <label class="inline-flex items-center gap-1.5 text-xs" style="color: var(--aui-text-secondary);">
        <span>{{ __('Date') }}</span>
        <input type="date"
               name="date_seance"
               value="{{ request()->query('date_seance', '') }}"
               class="aui-input aui-input-sm w-auto">
    </label>

    <div class="filter-daterange-group flex flex-wrap items-center gap-1.5">
        <label class="inline-flex items-center gap-1 text-xs" style="color: var(--aui-text-secondary);">
            <span>{{ __('Du') }}</span>
            <input type="date"
                   name="date_debut"
                   value="{{ request()->query('date_debut', '') }}"
                   class="aui-input aui-input-sm w-auto js-daterange-start">
        </label>
        <label class="inline-flex items-center gap-1 text-xs" style="color: var(--aui-text-secondary);">
            <span>{{ __('Au') }}</span>
            <input type="date"
                   name="date_fin"
                   value="{{ request()->query('date_fin', '') }}"
                   class="aui-input aui-input-sm w-auto js-daterange-end">
        </label>

        <div class="inline-flex items-center gap-1 ml-1">
            <button type="button" class="aui-btn aui-btn-soft aui-btn-xs js-daterange-preset" data-preset="today">
                {{ __("Aujourd'hui") }}
            </button>
            <button type="button" class="aui-btn aui-btn-soft aui-btn-xs js-daterange-preset" data-preset="week">
                {{ __('Cette semaine') }}
            </button>
            <button type="button" class="aui-btn aui-btn-soft aui-btn-xs js-daterange-preset" data-preset="month">
                {{ __('Ce mois') }}
            </button>
        </div>
    </div>
</div>
@endif
