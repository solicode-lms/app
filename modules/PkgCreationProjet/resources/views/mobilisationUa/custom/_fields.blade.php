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
    const critProtoEl = document.getElementById(@json($modalIdPrefix . '_criteres_evaluation_prototype'));
    const critProjetEl = document.getElementById(@json($modalIdPrefix . '_criteres_evaluation_projet'));
    const uaByProjetUrl = @json(route('mobilisationUas.uniteApprentissagesByProjet'));

    if (!uaEl || uaEl.dataset.gappMobilisationUaInit === '1') {
        return;
    }
    uaEl.dataset.gappMobilisationUaInit = '1';

    // Remplissage direct V3 des barèmes/critères dès le choix de l'UA (sans attendre DataCalcul)
    uaEl.removeAttribute('data-calcul');

    let lastLoadedProjetKey = undefined;
    let pendingRequestId = 0;
    let uaDefaultsMap = {};

    function getAlpineComponent() {
        const xRoot = modalEl ? modalEl.querySelector('[x-data]') : null;
        if (!xRoot) return null;
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            return window.Alpine.$data(xRoot);
        }
        return xRoot._x_dataStack ? xRoot._x_dataStack[0] : null;
    }

    function syncSummernote(textareaEl, html) {
        if (!textareaEl) return;
        const $ = window.jQuery;
        if ($ && $.fn && typeof $.fn.summernote === 'function' && $(textareaEl).data('summernote')) {
            textareaEl.dataset.gappSyncing = '1';
            $(textareaEl).summernote('code', html || '');
            delete textareaEl.dataset.gappSyncing;
        } else {
            textareaEl.value = html || '';
        }
    }

    function applyUaDefaults(uaId) {
        const alpine = getAlpineComponent();
        if (!alpine || !alpine.form || !uaId) {
            return;
        }

        const item = uaDefaultsMap[String(uaId)];
        if (!item) {
            return;
        }

        alpine.form.bareme_evaluation_prototype = item.bareme_evaluation_prototype ?? 4;
        alpine.form.bareme_evaluation_projet = item.bareme_evaluation_projet ?? 2;
        alpine.form.criteres_evaluation_prototype = item.criteres_evaluation_prototype ?? '';
        alpine.form.criteres_evaluation_projet = item.criteres_evaluation_projet ?? '';

        syncSummernote(critProtoEl, alpine.form.criteres_evaluation_prototype);
        syncSummernote(critProjetEl, alpine.form.criteres_evaluation_projet);
    }

    function applyUaOptions(items, desiredValue) {
        const $ = window.jQuery;
        const placeholder = uaEl.dataset.placeholder || 'Sélectionnez une option';
        const fragment = document.createDocumentFragment();

        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = placeholder;
        fragment.appendChild(emptyOpt);

        uaDefaultsMap = {};
        const validValues = new Set();
        (items || []).forEach((item) => {
            const val = String(item.id ?? '');
            validValues.add(val);
            uaDefaultsMap[val] = item;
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
        if (!projetEl) {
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
                credentials: 'same-origin',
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

        $ua.on('select2:select select2:clear', function() {
            if (uaEl.dataset.gappSyncing === '1') {
                return;
            }
            const alpine = getAlpineComponent();
            const rawVal = $ua.val();
            const nextVal = (rawVal === '' || rawVal === null || rawVal === undefined)
                ? ''
                : (/^\d+$/.test(String(rawVal)) ? Number(rawVal) : rawVal);

            if (alpine && alpine.form) {
                alpine.form.unite_apprentissage_id = nextVal;
            }
            if (nextVal !== '' && alpine && alpine.mode === 'create') {
                applyUaDefaults(nextVal);
            }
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
                const alpine = getAlpineComponent();
                refreshUaByProjet($projet.val(), alpine?.form?.unite_apprentissage_id ?? null, false);
            });
        }
    }

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastLoadedProjetKey = undefined;
        const defaultProjetId = event.detail?.defaults?.projet_id ?? '';
        setTimeout(() => {
            const alpine = getAlpineComponent();
            const pid = alpine?.form?.projet_id || defaultProjetId || projetEl?.value || '';
            refreshUaByProjet(pid, '', true);
        }, 40);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastLoadedProjetKey = undefined;
        setTimeout(() => {
            const alpine = getAlpineComponent();
            const projetId = event.detail?.item?.projet_id ?? alpine?.form?.projet_id ?? projetEl?.value ?? '';
            const uaId = event.detail?.item?.unite_apprentissage_id ?? alpine?.form?.unite_apprentissage_id ?? uaEl.value;
            refreshUaByProjet(projetId, uaId, true);
        }, 40);
    });
})();
</script>
@endsection
