@extends('PkgAbsences::seanceFormation._index')

@section('seanceFormation-index')
@parent
@if(!($isMany ?? false))
<script>
(function () {
    const root = document.getElementById('{{ $channelSlug ?? 'seanceFormation' }}-crud');
    if (!root) return;

    ['date_seance', 'date_debut', 'date_fin'].forEach((field) => {
        const el = root.querySelector(`select[data-gapp-filter="${field}"]`);
        const col = el ? el.closest('[class*="col-span-"], [class*="col-"]') : null;
        if (col) col.remove();
    });

    const dateSeanceEl = root.querySelector('input[name="date_seance"]');
    const dateDebutEl = root.querySelector('input[name="date_debut"]');
    const dateFinEl = root.querySelector('input[name="date_fin"]');

    function formatIsoDate(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function syncBounds() {
        if (!dateDebutEl || !dateFinEl) return;
        dateFinEl.min = dateDebutEl.value || '';
        dateDebutEl.max = dateFinEl.value || '';
    }

    function pushDateFilters() {
        if (!window.Alpine) return;
        const grid = window.Alpine.$data(root);
        if (!grid || !grid.filters) return;
        grid.filters.date_seance = dateSeanceEl?.value || '';
        grid.filters.date_debut = dateDebutEl?.value || '';
        grid.filters.date_fin = dateFinEl?.value || '';
        grid.applyFilters();
    }

    syncBounds();

    if (dateSeanceEl) {
        dateSeanceEl.addEventListener('change', () => {
            if (dateSeanceEl.value) {
                if (dateDebutEl) dateDebutEl.value = '';
                if (dateFinEl) dateFinEl.value = '';
                syncBounds();
            }
            pushDateFilters();
        });
    }

    if (dateDebutEl) {
        dateDebutEl.addEventListener('change', () => {
            if (dateDebutEl.value && dateFinEl?.value && dateDebutEl.value > dateFinEl.value) {
                dateFinEl.value = dateDebutEl.value;
            }
            if (dateDebutEl.value && dateSeanceEl) {
                dateSeanceEl.value = '';
            }
            syncBounds();
            pushDateFilters();
        });
    }

    if (dateFinEl) {
        dateFinEl.addEventListener('change', () => {
            if (dateDebutEl?.value && dateFinEl.value && dateDebutEl.value > dateFinEl.value) {
                dateDebutEl.value = dateFinEl.value;
            }
            if (dateFinEl.value && dateSeanceEl) {
                dateSeanceEl.value = '';
            }
            syncBounds();
            pushDateFilters();
        });
    }

    root.querySelectorAll('.js-daterange-preset').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const preset = btn.dataset.preset;
            const now = new Date();
            let startStr = '';
            let endStr = '';

            if (preset === 'today') {
                startStr = endStr = formatIsoDate(now);
            } else if (preset === 'week') {
                const day = now.getDay() || 7;
                const monday = new Date(now);
                monday.setDate(now.getDate() - (day - 1));
                const sunday = new Date(monday);
                sunday.setDate(monday.getDate() + 6);
                startStr = formatIsoDate(monday);
                endStr = formatIsoDate(sunday);
            } else if (preset === 'month') {
                startStr = formatIsoDate(new Date(now.getFullYear(), now.getMonth(), 1));
                endStr = formatIsoDate(new Date(now.getFullYear(), now.getMonth() + 1, 0));
            }

            if (dateSeanceEl) dateSeanceEl.value = '';
            if (dateDebutEl) dateDebutEl.value = startStr;
            if (dateFinEl) dateFinEl.value = endStr;
            syncBounds();
            pushDateFilters();
        });
    });

    window.addEventListener('gapp:context-filters-reset', (event) => {
        if (event?.detail?.channel && event.detail.channel !== '{{ $channel ?? 'seanceFormation' }}') return;
        if (dateSeanceEl) dateSeanceEl.value = '';
        if (dateDebutEl) dateDebutEl.value = '';
        if (dateFinEl) dateFinEl.value = '';
        syncBounds();
    });
})();
</script>
@endif
@endsection
