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
    const formGroup = apprenantsEl.closest('.form-group');
    if (formGroup) {
        alertEl = document.createElement('div');
        alertEl.id = @json($modalIdPrefix . '_regle_gestion_taches_equipe_alert');
        alertEl.className = 'alert alert-warning py-2 px-3 mt-2 mb-1 d-none regle-gestion-taches-equipe-alert';
        alertEl.style.fontSize = '0.82rem';
        alertEl.style.borderLeft = '3px solid #ffc107';
        alertEl.innerHTML =
            '<i class="fas fa-exclamation-triangle mr-1 text-warning"></i>' +
            '<strong>Règle de gestion des tâches d\'équipe :</strong>' +
            '<div class="mt-1">' +
            'Seules les réalisations de tâches à l\'état « À faire » (TODO) seront supprimées lors du retrait d\'un apprenant. ' +
            'Si des tâches sont déjà en cours ou validées, vous devez d\'abord remettre leur état à TODO pour pouvoir retirer l\'apprenant.' +
            '</div>';

        const feedbackEl = formGroup.querySelector('.invalid-feedback');
        if (feedbackEl) {
            formGroup.insertBefore(alertEl, feedbackEl);
        } else {
            formGroup.appendChild(alertEl);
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

    function updateAlertVisibility(currentValues) {
        if (!alertEl) return;
        const currentVals = (currentValues || []).map(String);
        const hasRemovedMember = initialMembers.some((id) => !currentVals.includes(id));
        if (hasRemovedMember) {
            alertEl.classList.remove('d-none');
        } else {
            alertEl.classList.add('d-none');
        }
    }

    function applyApprenantOptions(items, desiredValues) {
        const $ = window.jQuery;
        const fragment = document.createDocumentFragment();
        const validIds = new Set();

        (items || []).forEach((item) => {
            const val = String(item.id ?? '');
            validIds.add(val);
            const option = document.createElement('option');
            option.value = val;
            option.textContent = String(item.label ?? val);
            fragment.appendChild(option);
        });

        const selectedStrings = (Array.isArray(desiredValues) ? desiredValues : [])
            .map(String)
            .filter((val) => validIds.has(val));

        apprenantsEl.dataset.gappSyncing = '1';
        apprenantsEl.innerHTML = '';
        apprenantsEl.appendChild(fragment);

        if ($ && $(apprenantsEl).hasClass('select2-hidden-accessible')) {
            $(apprenantsEl).val(selectedStrings).trigger('change.select2');
        } else {
            Array.from(apprenantsEl.options).forEach((opt) => {
                opt.selected = selectedStrings.includes(opt.value);
            });
        }
        delete apprenantsEl.dataset.gappSyncing;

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
            const $ = window.jQuery;
            const currentVals = desiredValues !== null
                ? desiredValues
                : (alpine?.form?.apprenants ?? ($ ? $(apprenantsEl).val() : []));
            applyApprenantOptions(data.apprenants || [], currentVals);
        } catch (_) {
            // Ignorer silencieusement en cas d'annulation réseau
        }
    }

    function matchesChannel(detail) {
        if (!detail) return false;
        return detail.channel ? detail.channel === channelName : detail.entity === 'equipeProjet';
    }

    const $ = window.jQuery;
    if ($ && $.fn) {
        const $apprenants = $(apprenantsEl);

        $apprenants.on('change.gappEquipeProjet', function() {
            if (apprenantsEl.dataset.gappSyncing === '1') {
                return;
            }
            updateAlertVisibility($apprenants.val());
        });

        $apprenants.on('change.select2', function() {
            if (waitingInitialMembers) {
                const alpine = getAlpineComponent();
                const vals = Array.isArray(alpine?.form?.apprenants)
                    ? alpine.form.apprenants.map(String)
                    : ($apprenants.val() || []).map(String);
                initialMembers = vals;
                waitingInitialMembers = false;
                updateAlertVisibility(vals);

                if (projetEl && !projetEl.disabled) {
                    refreshApprenantsByProjet(alpine?.form?.projet_id ?? projetEl.value, vals, false);
                }
            } else {
                updateAlertVisibility($apprenants.val());
            }
        });

        $apprenants.on('select2:unselecting', function(e) {
            const removedId = String(e.params?.args?.data?.id ?? '');
            if (!removedId || !initialMembers.includes(removedId)) {
                return;
            }

            if (window.Swal) {
                e.preventDefault();
                window.Swal.fire({
                    title: "Règle de gestion des tâches d'équipe :",
                    html: "Seules les réalisations de tâches à l'état « À faire » (TODO) seront supprimées lors du retrait d'un apprenant. Si des tâches sont déjà en cours ou validées, vous devez d'abord remettre leur état à TODO pour pouvoir retirer l'apprenant.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Continuer le retrait',
                    cancelButtonText: 'Annuler',
                }).then((result) => {
                    if (result.isConfirmed) {
                        const currentVals = $apprenants.val() || [];
                        const newVals = currentVals.filter((id) => String(id) !== removedId);
                        $apprenants.val(newVals).trigger('change');
                    }
                });
            }
        });

        if (projetEl) {
            const $projet = $(projetEl);

            $projet.on('change.gappEquipeProjet', function() {
                if (projetEl.dataset.gappSyncing === '1') {
                    return;
                }
                refreshApprenantsByProjet($projet.val(), ($apprenants.val() || []).map(String), true);
            });

            $projet.on('change.select2', function() {
                if (!projetEl.disabled && !waitingInitialMembers) {
                    const alpine = getAlpineComponent();
                    refreshApprenantsByProjet($projet.val(), alpine?.form?.apprenants ?? null, false);
                }
            });
        }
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
