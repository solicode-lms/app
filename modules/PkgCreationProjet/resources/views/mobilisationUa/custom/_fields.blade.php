@extends('PkgCreationProjet::mobilisationUa._fields')

@section('mobilisationUa-form')
@parent
@php
    $channel = $channel ?? 'mobilisationUa';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
@endphp
<script>
(function() {
    const channelName = @json($channel);
    const modalEl = document.getElementById(@json($modalIdPrefix . '-form-modal'));
    const uaEl = document.getElementById(@json($modalIdPrefix . '_unite_apprentissage_id'));
    const projetEl = document.getElementById(@json($modalIdPrefix . '_projet_id'));
    const uaByProjetUrl = @json(route('mobilisationUas.uniteApprentissagesByProjet'));

    if (!uaEl || uaEl.dataset.gappMobilisationUaInit === '1') {
        return;
    }
    uaEl.dataset.gappMobilisationUaInit = '1';

    let lastLoadedProjetKey = undefined;
    let pendingRequestId = 0;

    function getAlpineComponent() {
        const xRoot = modalEl ? modalEl.querySelector('[x-data]') : null;
        if (!xRoot) return null;
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            return window.Alpine.$data(xRoot);
        }
        return xRoot._x_dataStack ? xRoot._x_dataStack[0] : null;
    }

    function applyUaOptions(items, desiredValue) {
        const $ = window.jQuery;
        const placeholder = uaEl.dataset.placeholder || 'Sélectionnez une option';
        const fragment = document.createDocumentFragment();

        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = placeholder;
        fragment.appendChild(emptyOpt);

        const validValues = new Set();
        (items || []).forEach((item) => {
            const val = String(item.id ?? '');
            validValues.add(val);
            const option = document.createElement('option');
            option.value = val;
            option.textContent = String(item.label ?? val);
            fragment.appendChild(option);
        });

        const normalizedDesired = desiredValue !== null && desiredValue !== undefined ? String(desiredValue) : '';
        const finalValue = normalizedDesired !== '' && validValues.has(normalizedDesired) ? normalizedDesired : '';

        uaEl.dataset.gappSyncing = '1';
        uaEl.innerHTML = '';
        uaEl.appendChild(fragment);

        if ($ && $(uaEl).hasClass('select2-hidden-accessible')) {
            $(uaEl).val(finalValue).trigger('change.select2');
        } else {
            uaEl.value = finalValue;
        }
        delete uaEl.dataset.gappSyncing;

        const alpine = getAlpineComponent();
        if (alpine && alpine.form) {
            alpine.form.unite_apprentissage_id = finalValue === '' ? '' : (/^\d+$/.test(finalValue) ? Number(finalValue) : finalValue);
        }
    }

    async function refreshUaByProjet(projetId, desiredValue = null, force = false) {
        if (!projetEl || projetEl.disabled) {
            return;
        }

        const projetKey = projetId ? String(projetId) : '';
        if (!force && lastLoadedProjetKey === projetKey) {
            return;
        }

        const requestId = ++pendingRequestId;
        const url = projetKey ? `${uaByProjetUrl}?projet_id=${encodeURIComponent(projetKey)}` : uaByProjetUrl;

        try {
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok || requestId !== pendingRequestId) {
                return;
            }
            const data = await response.json();
            if (requestId !== pendingRequestId) {
                return;
            }
            lastLoadedProjetKey = projetKey;
            const alpine = getAlpineComponent();
            const currentVal = desiredValue !== null ? desiredValue : (alpine?.form?.unite_apprentissage_id ?? uaEl.value);
            applyUaOptions(data.uniteApprentissages || [], currentVal);
        } catch (_) {
            // Ignorer silencieusement en cas d'annulation réseau
        }
    }

    function matchesChannel(detail) {
        if (!detail) return false;
        return detail.channel ? detail.channel === channelName : detail.entity === 'mobilisationUa';
    }

    const $ = window.jQuery;
    if ($ && $.fn) {
        const $ua = $(uaEl);

        // Pont Select2 -> événement DOM natif pour déclencher entityFormModal::bindDataCalculInputs()
        $ua.on('select2:select select2:clear', function() {
            if (uaEl.dataset.gappSyncing === '1') {
                return;
            }
            setTimeout(() => {
                uaEl.dispatchEvent(new Event('change'));
            }, 0);
        });

        if (projetEl) {
            const $projet = $(projetEl);

            $projet.on('change.gappMobilisationUa', function() {
                if (projetEl.dataset.gappSyncing === '1') {
                    return;
                }
                refreshUaByProjet($projet.val(), null, true);
            });

            $projet.on('change.select2', function() {
                if (!projetEl.disabled) {
                    const alpine = getAlpineComponent();
                    refreshUaByProjet($projet.val(), alpine?.form?.unite_apprentissage_id ?? null, false);
                }
            });
        }
    }

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        setTimeout(() => {
            if (projetEl && !projetEl.disabled) {
                const alpine = getAlpineComponent();
                refreshUaByProjet(alpine?.form?.projet_id ?? projetEl.value, alpine?.form?.unite_apprentissage_id ?? '', false);
            }
        }, 0);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        setTimeout(() => {
            if (projetEl && !projetEl.disabled) {
                const alpine = getAlpineComponent();
                const projetId = event.detail?.item?.projet_id ?? alpine?.form?.projet_id ?? projetEl.value;
                const uaId = event.detail?.item?.unite_apprentissage_id ?? alpine?.form?.unite_apprentissage_id ?? uaEl.value;
                refreshUaByProjet(projetId, uaId, false);
            }
        }, 0);
    });
})();
</script>
@endsection
