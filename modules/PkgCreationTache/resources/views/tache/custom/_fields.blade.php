@extends('PkgCreationTache::tache._fields')

@section('tache-form')
@parent
@php
    $channel = $channel ?? 'tache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
@endphp
<script>
(function() {
    const channelName = @json($channel);
    const modalEl = document.getElementById(@json($modalIdPrefix . '-form-modal'));
    const checkboxEl = document.getElementById(@json($modalIdPrefix . '_is_live_coding_task'));
    const seuilInputEl = document.getElementById(@json($modalIdPrefix . '_seuil_live_coding'));

    if (!seuilInputEl || seuilInputEl.dataset.gappTacheLiveCodingInit === '1') {
        return;
    }
    seuilInputEl.dataset.gappTacheLiveCodingInit = '1';

    const seuilGroup = seuilInputEl.closest('.form-group');

    seuilInputEl.min = '1';
    seuilInputEl.max = '100';
    seuilInputEl.placeholder = "Hérité de l'affectation (défaut : 50%)";

    // Enrichir l'input avec le suffixe % et l'aide contextuelle sans casser le DOM Alpine
    if (seuilGroup && !seuilInputEl.parentElement.classList.contains('input-group')) {
        const wrapper = document.createElement('div');
        wrapper.className = 'input-group';
        seuilInputEl.parentNode.insertBefore(wrapper, seuilInputEl);
        wrapper.appendChild(seuilInputEl);

        const append = document.createElement('div');
        append.className = 'input-group-append';
        append.innerHTML = '<span class="input-group-text">%</span>';
        wrapper.appendChild(append);

        const help = document.createElement('small');
        help.className = 'form-text text-muted';
        help.textContent = "Laissez vide pour hériter du seuil défini sur l'affectation du groupe (ou 50% par défaut).";
        wrapper.insertAdjacentElement('afterend', help);
    }

    function getAlpineComponent() {
        const xRoot = modalEl ? modalEl.querySelector('[x-data]') : null;
        if (!xRoot) return null;
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            return window.Alpine.$data(xRoot);
        }
        return xRoot._x_dataStack ? xRoot._x_dataStack[0] : null;
    }

    function syncSeuilVisibility() {
        if (!seuilGroup) return;
        const alpine = getAlpineComponent();
        const isBulk = alpine && alpine.mode === 'bulk';
        const isLiveCoding = alpine && alpine.form
            ? Boolean(alpine.form.is_live_coding_task)
            : Boolean(checkboxEl && checkboxEl.checked);

        seuilGroup.style.display = (isBulk || isLiveCoding) ? '' : 'none';
    }

    if (checkboxEl) {
        checkboxEl.addEventListener('change', () => setTimeout(syncSeuilVisibility, 10));
    }

    window.addEventListener('gapp:open-create', (event) => {
        if (event?.detail?.channel && event.detail.channel !== channelName) {
            return;
        }
        setTimeout(syncSeuilVisibility, 30);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (event?.detail?.channel && event.detail.channel !== channelName) {
            return;
        }
        setTimeout(syncSeuilVisibility, 30);
    });

    window.addEventListener('gapp:open-bulk-edit', (event) => {
        if (event?.detail?.channel && event.detail.channel !== channelName) {
            return;
        }
        setTimeout(syncSeuilVisibility, 30);
    });

    syncSeuilVisibility();
})();
</script>
@endsection
