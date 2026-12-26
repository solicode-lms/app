@extends('PkgAbsences::presence._index')

@section('presence-index')
@parent
@if(!($isMany ?? false))
<script>
(function () {
    const root = document.getElementById('{{ $channelSlug ?? 'presence' }}-crud');
    if (!root) return;

    ['date_debut', 'date_fin'].forEach((field) => {
        const el = root.querySelector(`select[data-gapp-filter="${field}"]`);
        const col = el ? el.closest('[class*="col-span-"], [class*="col-"]') : null;
        if (col) col.remove();
    });

    const dateDebutInput = root.querySelector('input[data-presence-date="date_debut"]');
    const dateFinInput = root.querySelector('input[data-presence-date="date_fin"]');

    const syncGridDate = (key, val) => {
        if (!window.Alpine) return;
        const grid = window.Alpine.$data(root);
        if (!grid || !grid.filters) return;
        grid.filters[key] = val || '';
        grid.applyFilters();
    };

    if (dateDebutInput) {
        dateDebutInput.addEventListener('change', () => syncGridDate('date_debut', dateDebutInput.value));
    }
    if (dateFinInput) {
        dateFinInput.addEventListener('change', () => syncGridDate('date_fin', dateFinInput.value));
    }

    window.addEventListener('gapp:context-filters-reset', (event) => {
        if (event?.detail?.channel && event.detail.channel !== '{{ $channel ?? 'presence' }}') return;
        if (dateDebutInput) dateDebutInput.value = '';
        if (dateFinInput) dateFinInput.value = '';
    });
})();
</script>
@endif
@endsection
