{{-- Bloc libre positionné (`custom_blocks`) : aperçu éditorial temps réel partageant l'état Alpine `form` --}}
<div class="rounded-xl border p-3.5"
     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 text-xs font-semibold" style="color: var(--aui-text-muted);">
            <i class="fas fa-eye" style="color: var(--aui-primary);"></i>
            <span>{{ __('Aperçu en direct de l’article') }}</span>
        </div>
        <span class="aui-badge"
              :class="form.est_publie ? 'aui-badge-success' : 'aui-badge-neutral'"
              x-text="form.est_publie ? '{{ __('Publié') }}' : '{{ __('Brouillon') }}'"></span>
    </div>
    <p class="mt-2 text-sm font-semibold"
       style="color: var(--aui-text);"
       x-text="form.titre && form.titre.trim() !== '' ? form.titre : '{{ __('Sans titre pour le moment…') }}'"></p>
    <p class="mt-1 text-xs aui-tabular" style="color: var(--aui-text-muted);" x-show="form.date_publication">
        <i class="far fa-calendar-alt mr-1"></i>
        <span x-text="form.date_publication"></span>
    </p>
</div>
