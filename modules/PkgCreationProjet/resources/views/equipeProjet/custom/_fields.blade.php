@extends('PkgCreationProjet::equipeProjet._fields')

@section('equipeProjet-form')
@parent
@php
    $channel = $channel ?? 'equipeProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
@endphp
<script>
(function() {
    const channelName = @json($channel);
    const modalEl = document.getElementById(@json($modalIdPrefix . '-form-modal'));
    const apprenantsEl = document.getElementById(@json($modalIdPrefix . '_apprenants'));
    const projetEl = document.getElementById(@json($modalIdPrefix . '_projet_id'));
    const apprenantsByProjetUrl = @json(route('equipeProjets.apprenantsByProjet'));

    if (!apprenantsEl || apprenantsEl.dataset.gappEquipeInit === '1') {
        return;
    }
    apprenantsEl.dataset.gappEquipeInit = '1';

    // Injecter l'alerte sous le sélecteur apprenants sans modifier la vue verrouillée _fields.blade.php
    let alertEl = null;
    const fieldContainer = apprenantsEl.closest('[x-show]') || apprenantsEl.parentElement;
    if (fieldContainer) {
        alertEl = document.createElement('div');
        alertEl.id = @json($modalIdPrefix . '_regle_gestion_taches_equipe_alert');
        alertEl.className = 'mt-2 hidden rounded-lg border px-3 py-2 text-xs regle-gestion-taches-equipe-alert';
        alertEl.style.backgroundColor = 'var(--aui-status-warning-soft)';
        alertEl.style.borderColor = 'var(--aui-status-warning-border)';
        alertEl.style.borderLeftWidth = '3px';
        alertEl.style.borderLeftColor = 'var(--aui-status-warning)';
        alertEl.style.color = 'var(--aui-status-warning-text)';
        alertEl.innerHTML =
            '<div class="flex items-start gap-2">' +
            '<i class="fas fa-exclamation-triangle mt-0.5 shrink-0"></i>' +
            '<div>' +
            '<strong>Règle de gestion des tâches d\'équipe :</strong>' +
            '<div class="mt-1">' +
            'Seules les réalisations de tâches à l\'état « À faire » (TODO) seront supprimées lors du retrait d\'un apprenant. ' +
            'Si des tâches sont déjà en cours ou validées, vous devez d\'abord remettre leur état à TODO pour pouvoir retirer l\'apprenant.' +
            '</div>' +
            '</div>' +
            '</div>';

        const errorEl = fieldContainer.querySelector('.aui-error');
        if (errorEl) {
            fieldContainer.insertBefore(alertEl, errorEl);
        } else {
            fieldContainer.appendChild(alertEl);
        }
    }

    let initialMembers = [];
    let waitingInitialMembers = false;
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

    function getSelectedApprenantValues() {
        return Array.from(apprenantsEl.selectedOptions || [])
            .map((opt) => String(opt.value))
            .filter(Boolean);
    }

    function updateAlertVisibility(currentValues) {
        if (!alertEl) return;
        const currentVals = (currentValues || []).map(String);
        const hasRemovedMember = initialMembers.some((id) => !currentVals.includes(id));
        alertEl.classList.toggle('hidden', !hasRemovedMember);
    }

    function applyApprenantOptions(items, desiredValues) {
        const normalizedItems = (items || []).map((item) => ({
            id: String(item.id ?? ''),
            label: String(item.label ?? item.id ?? ''),
        }));
        const desiredList = (Array.isArray(desiredValues) ? desiredValues : []).map(String);

        let selectedStrings = [];
        if (window.GappUI?.Select2Adapter?.updateOptions) {
            const result = window.GappUI.Select2Adapter.updateOptions(apprenantsEl, normalizedItems, desiredList);
            selectedStrings = Array.isArray(result) ? result.map(String) : [];
        } else {
            const validIds = new Set(normalizedItems.map((i) => i.id));
            selectedStrings = desiredList.filter((val) => validIds.has(val));
            const fragment = document.createDocumentFragment();
            normalizedItems.forEach((item) => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.label;
                option.selected = selectedStrings.includes(item.id);
                fragment.appendChild(option);
            });
            apprenantsEl.dataset.gappSyncing = '1';
            apprenantsEl.innerHTML = '';
            apprenantsEl.appendChild(fragment);
            delete apprenantsEl.dataset.gappSyncing;
        }

        const alpine = getAlpineComponent();
        if (alpine && alpine.form) {
            alpine.form.apprenants = selectedStrings.map((v) => (/^\d+$/.test(v) ? Number(v) : v));
        }

        updateAlertVisibility(selectedStrings);
    }

    async function refreshApprenantsByProjet(projetId, desiredValues = null, force = false) {
        if (!projetEl || projetEl.disabled) {
            return;
        }

        const projetKey = projetId ? String(projetId) : '';
        if (!force && lastLoadedProjetKey === projetKey) {
            return;
        }

        const requestId = ++pendingRequestId;
        const url = projetKey
            ? `${apprenantsByProjetUrl}?projet_id=${encodeURIComponent(projetKey)}`
            : apprenantsByProjetUrl;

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
            const currentVals = desiredValues !== null
                ? desiredValues
                : (alpine?.form?.apprenants ?? getSelectedApprenantValues());
            applyApprenantOptions(data.apprenants || [], currentVals);
        } catch (_) {
            // Ignorer silencieusement en cas d'annulation réseau
        }
    }

    function matchesChannel(detail) {
        if (!detail) return false;
        return detail.channel ? detail.channel === channelName : detail.entity === 'equipeProjet';
    }

    apprenantsEl.addEventListener('change', () => {
        if (apprenantsEl.dataset.gappSyncing === '1') {
            return;
        }
        const vals = getSelectedApprenantValues();
        if (waitingInitialMembers) {
            initialMembers = vals;
            waitingInitialMembers = false;
        }
        updateAlertVisibility(vals);
    });

    if (projetEl) {
        projetEl.addEventListener('change', () => {
            if (projetEl.dataset.gappSyncing === '1') {
                return;
            }
            refreshApprenantsByProjet(projetEl.value, getSelectedApprenantValues(), true);
        });
    }

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        waitingInitialMembers = false;
        initialMembers = [];
        updateAlertVisibility([]);

        setTimeout(() => {
            if (projetEl && !projetEl.disabled) {
                const alpine = getAlpineComponent();
                refreshApprenantsByProjet(alpine?.form?.projet_id ?? projetEl.value, alpine?.form?.apprenants ?? [], false);
            }
        }, 0);
    });

    window.addEventListener('gapp:open-bulk-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        waitingInitialMembers = false;
        initialMembers = [];
        updateAlertVisibility([]);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        const item = event.detail?.item;
        if (item && Array.isArray(item.apprenants)) {
            waitingInitialMembers = false;
            initialMembers = item.apprenants.map(String);
            updateAlertVisibility(initialMembers);

            setTimeout(() => {
                if (projetEl && !projetEl.disabled) {
                    refreshApprenantsByProjet(item.projet_id ?? projetEl.value, initialMembers, false);
                }
            }, 0);
        } else {
            waitingInitialMembers = true;
            initialMembers = [];
            updateAlertVisibility([]);
        }
    });
})();
</script>
@endsection
