@if(!($isMany ?? false))
<div class="flex flex-wrap items-center gap-2">
    <label class="inline-flex items-center gap-1.5 text-xs" style="color: var(--aui-text-secondary);">
        <span>{{ __('Du') }}</span>
        <input type="date"
               name="date_debut"
               data-presence-date="date_debut"
               value="{{ request()->query('date_debut', '') }}"
               class="aui-input aui-input-sm w-auto">
    </label>
    <label class="inline-flex items-center gap-1.5 text-xs" style="color: var(--aui-text-secondary);">
        <span>{{ __('Au') }}</span>
        <input type="date"
               name="date_fin"
               data-presence-date="date_fin"
               value="{{ request()->query('date_fin', '') }}"
               class="aui-input aui-input-sm w-auto">
    </label>
</div>
@endif
