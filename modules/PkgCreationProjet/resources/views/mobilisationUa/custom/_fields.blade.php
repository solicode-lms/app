@extends('PkgCreationProjet::mobilisationUa._fields')

@section('mobilisationUa-form')
@parent
@php
    $channel = $channel ?? 'mobilisationUa';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $scopedEditableFields = $channel !== 'mobilisationUa'
        ? app(\Modules\PkgCreationProjet\Services\MobilisationUaService::class)->getFieldsEditable()
        : null;
    $initialUaDefaults = ($uniteApprentissages ?? collect())
        ->mapWithKeys(static function ($ua) {
            $n2 = $ua->critereEvaluations?->filter(static fn ($c) => optional($c->phaseEvaluation)->code === 'N2') ?? collect();
            $n3 = $ua->critereEvaluations?->filter(static fn ($c) => optional($c->phaseEvaluation)->code === 'N3') ?? collect();
            $bProto = $n2->sum('bareme');
            $bProj = $n3->sum('bareme');
            if (((float) $bProto + (float) $bProj) <= 0) {
                $bProto = 4;
                $bProj = 2;
            }

            $cProtoList = $n2->pluck('intitule')->filter()->values()->all();
            $cProjList = $n3->pluck('intitule')->filter()->values()->all();

            return [
                (string) $ua->id => [
                    'bareme_evaluation_prototype' => $bProto,
                    'bareme_evaluation_projet' => $bProj,
                    'criteres_evaluation_prototype' => empty($cProtoList) ? '' : '<ul><li>' . implode('</li><li>', $cProtoList) . '</li></ul>',
                    'criteres_evaluation_projet' => empty($cProjList) ? '' : '<ul><li>' . implode('</li><li>', $cProjList) . '</li></ul>',
                ],
            ];
        })
        ->all();
@endphp
<script>
(function() {
    const channelName = @json($channel);
    const modalId = @json($modalIdPrefix . '-form-modal');
    const uaId = @json($modalIdPrefix . '_unite_apprentissage_id');
    const projetId = @json($modalIdPrefix . '_projet_id');
    const getModalEl = () => document.getElementById(modalId);
    const getUaEl = () => document.getElementById(uaId);
    const getProjetEl = () => document.getElementById(projetId);
    const uaByProjetUrl = @json(route('mobilisationUas.uniteApprentissagesByProjet'));
    const initialUaDefaults = @json($initialUaDefaults);
    const scopedEditableFields = @json($scopedEditableFields);

    window.__gappMobilisationUaInit = window.__gappMobilisationUaInit || {};
    if (window.__gappMobilisationUaInit[modalId]) {
        return;
    }
    window.__gappMobilisationUaInit[modalId] = true;

    let lastLoadedProjetKey = undefined;
    let pendingRequestId = 0;

    function getAlpineComponent() {
        const modalEl = getModalEl();
        const xRoot = modalEl ? (modalEl.querySelector('[x-data*="entityFormModal"]') || modalEl.querySelector('[x-data]')) : null;
        if (!xRoot) return null;
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            return window.Alpine.$data(xRoot);
        }
        return xRoot._x_dataStack ? xRoot._x_dataStack[0] : null;
    }

    function pushOptionDefaults(map, onlyIfEmpty = false) {
        const alpine = getAlpineComponent();
        if (!alpine || typeof alpine.setOptionDefaults !== 'function') {
            return;
        }
        if (onlyIfEmpty && alpine.optionDefaults?.unite_apprentissage_id && Object.keys(alpine.optionDefaults.unite_apprentissage_id).length > 0) {
            return;
        }
        alpine.setOptionDefaults('unite_apprentissage_id', map || {});
    }

    function syncInitialDefaults() {
        if (initialUaDefaults && Object.keys(initialUaDefaults).length > 0) {
            pushOptionDefaults(initialUaDefaults, true);
        }
    }

    document.addEventListener('alpine:initialized', syncInitialDefaults);
    document.addEventListener('DOMContentLoaded', () => setTimeout(syncInitialDefaults, 0));

    function applyUaOptions(items, desiredValue) {
        const uaEl = getUaEl();
        if (!uaEl) return;

        const uaDefaultsMap = {};
        const normalizedItems = (items || []).map((item) => {
            const val = String(item.id ?? '');
            uaDefaultsMap[val] = {
                bareme_evaluation_prototype: item.bareme_evaluation_prototype ?? 4,
                bareme_evaluation_projet: item.bareme_evaluation_projet ?? 2,
                criteres_evaluation_prototype: item.criteres_evaluation_prototype ?? '',
                criteres_evaluation_projet: item.criteres_evaluation_projet ?? '',
            };
            return {
                id: val,
                label: String(item.label ?? val),
            };
        });

        pushOptionDefaults(uaDefaultsMap);

        const normalizedDesired = desiredValue !== null && desiredValue !== undefined ? String(desiredValue) : '';
        let finalValue = '';
        if (window.GappUI?.Select2Adapter?.updateOptions) {
            const next = window.GappUI.Select2Adapter.updateOptions(uaEl, normalizedItems, normalizedDesired);
            finalValue = Array.isArray(next) ? (next[0] ?? '') : String(next ?? '');
        } else {
            const validValues = new Set(normalizedItems.map((i) => i.id));
            finalValue = normalizedDesired !== '' && validValues.has(normalizedDesired) ? normalizedDesired : '';
            const fragment = document.createDocumentFragment();
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = uaEl.dataset.placeholder || 'Sélectionnez une option';
            fragment.appendChild(emptyOpt);
            normalizedItems.forEach((item) => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.label;
                fragment.appendChild(option);
            });
            uaEl.dataset.gappSyncing = '1';
            uaEl.innerHTML = '';
            uaEl.appendChild(fragment);
            uaEl.value = finalValue;
            delete uaEl.dataset.gappSyncing;
        }

        const alpine = getAlpineComponent();
        if (alpine && alpine.form) {
            alpine.form.unite_apprentissage_id = finalValue === '' ? '' : (/^\d+$/.test(finalValue) ? Number(finalValue) : finalValue);
        }
    }

    async function refreshUaByProjet(projetIdVal, desiredValue = null, force = false) {
        const projetEl = getProjetEl();
        const uaEl = getUaEl();
        if (!projetEl || !uaEl) {
            return;
        }

        const projetKey = projetIdVal ? String(projetIdVal) : '';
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
            const currentVal = desiredValue !== null ? desiredValue : (alpine?.form?.unite_apprentissage_id ?? getUaEl()?.value);
            applyUaOptions(data.uniteApprentissages || [], currentVal);
        } catch (_) {
            // Ignorer silencieusement en cas d'annulation réseau
        }
    }

    function matchesChannel(detail) {
        if (!detail) return false;
        return detail.channel ? detail.channel === channelName : detail.entity === 'mobilisationUa';
    }

    document.addEventListener('change', (event) => {
        if (event.target && event.target.id === projetId) {
            if (event.target.dataset.gappSyncing === '1') {
                return;
            }
            refreshUaByProjet(event.target.value, null, true);
        }
    });

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastLoadedProjetKey = undefined;
        syncInitialDefaults();
        const defaultProjetId = event.detail?.defaults?.projet_id ?? '';
        setTimeout(() => {
            syncInitialDefaults();
            const alpine = getAlpineComponent();
            if (alpine && Array.isArray(scopedEditableFields)) {
                alpine.editableFields = [...scopedEditableFields];
            }
            const pid = alpine?.form?.projet_id || defaultProjetId || getProjetEl()?.value || '';
            refreshUaByProjet(pid, null, true);
        }, 0);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastLoadedProjetKey = undefined;
        syncInitialDefaults();
        setTimeout(() => {
            syncInitialDefaults();
            const alpine = getAlpineComponent();
            if (alpine && Array.isArray(scopedEditableFields)) {
                alpine.editableFields = [...scopedEditableFields];
            }
            const pId = event.detail?.item?.projet_id ?? alpine?.form?.projet_id ?? getProjetEl()?.value ?? '';
            const uaVal = event.detail?.item?.unite_apprentissage_id ?? alpine?.form?.unite_apprentissage_id ?? getUaEl()?.value;
            refreshUaByProjet(pId, uaVal, true);
        }, 0);
    });
})();
</script>
@endsection
