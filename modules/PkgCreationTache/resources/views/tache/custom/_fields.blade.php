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
    const prefix = @json($modalIdPrefix);
    const modalId = `${prefix}-form-modal`;
    const getModalEl = () => document.getElementById(modalId);
    const getCheckboxEl = () => document.getElementById(`${prefix}_is_live_coding_task`);
    const getSeuilInputEl = () => document.getElementById(`${prefix}_seuil_live_coding`);

    window.__gappTacheLiveCodingInit = window.__gappTacheLiveCodingInit || {};
    if (window.__gappTacheLiveCodingInit[modalId]) {
        return;
    }
    window.__gappTacheLiveCodingInit[modalId] = true;

    function enhanceSeuilInput() {
        const seuilInputEl = getSeuilInputEl();
        if (!seuilInputEl) return null;

        seuilInputEl.min = '1';
        seuilInputEl.max = '100';
        seuilInputEl.placeholder = "Hérité de l'affectation (défaut : 50%)";

        const seuilGroup = seuilInputEl.closest('[x-show]') || seuilInputEl.parentElement;
        if (seuilGroup && !seuilInputEl.dataset.auiPercentWrapped) {
            seuilInputEl.dataset.auiPercentWrapped = '1';
            const wrapper = document.createElement('div');
            wrapper.className = 'flex items-center gap-1.5';
            seuilInputEl.parentNode.insertBefore(wrapper, seuilInputEl);
            seuilInputEl.classList.add('flex-1', 'min-w-0');
            wrapper.appendChild(seuilInputEl);

            const suffix = document.createElement('span');
            suffix.className = 'aui-badge aui-badge-neutral shrink-0 px-2.5 py-1.5 text-xs font-semibold';
            suffix.textContent = '%';
            wrapper.appendChild(suffix);

            const help = document.createElement('p');
            help.className = 'aui-help';
            help.textContent = "Laissez vide pour hériter du seuil défini sur l'affectation du groupe (ou 50% par défaut).";
            wrapper.insertAdjacentElement('afterend', help);
        }

        return seuilGroup;
    }

    function getAlpineComponent() {
        const modalEl = getModalEl();
        const xRoot = modalEl ? (modalEl.querySelector('[x-data*="entityFormModal"]') || modalEl.querySelector('[x-data]')) : null;
        if (!xRoot) return null;
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            return window.Alpine.$data(xRoot);
        }
        return xRoot._x_dataStack ? xRoot._x_dataStack[0] : null;
    }

    function syncSeuilVisibility() {
        const seuilGroup = enhanceSeuilInput();
        if (!seuilGroup) return;
        const checkboxEl = getCheckboxEl();
        const alpine = getAlpineComponent();
        const isBulk = alpine && alpine.mode === 'bulk';
        const isLiveCoding = alpine && alpine.form
            ? Boolean(alpine.form.is_live_coding_task)
            : Boolean(checkboxEl && checkboxEl.checked);

        seuilGroup.style.display = (isBulk || isLiveCoding) ? '' : 'none';
    }

    document.addEventListener('change', (event) => {
        if (event.target && event.target.id === `${prefix}_is_live_coding_task`) {
            setTimeout(syncSeuilVisibility, 10);
        }
    });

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

    enhanceSeuilInput();
    syncSeuilVisibility();
})();
</script>
@endsection
