@extends('PkgRealisationProjets::affectationProjet._fields')

@section('affectationProjet-form')
@parent
@php
    $channel = $channel ?? 'affectationProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $seuilMoyen = $seuil_blocage_moyen ?? \Modules\PkgRealisationProjets\Models\AffectationProjet::getMoyenneSeuilBlocage();
@endphp
<script>
(function() {
    const channelName = @json($channel);
    const modalEl = document.getElementById(@json($modalIdPrefix . '-form-modal'));
    const projetEl = document.getElementById(@json($modalIdPrefix . '_projet_id'));
    const groupeEl = document.getElementById(@json($modalIdPrefix . '_groupe_id'));
    const sousGroupeEl = document.getElementById(@json($modalIdPrefix . '_sous_groupe_id'));
    const seuilBlocageEl = document.getElementById(@json($modalIdPrefix . '_seuil_blocage_minutes'));
    const seuilLiveEl = document.getElementById(@json($modalIdPrefix . '_seuil_live_coding'));
    const groupesByProjetUrl = @json(route('affectationProjets.groupesByProjet'));
    const sousGroupesGetDataUrl = @json(route('sousGroupes.getData'));
    const seuilMoyenVal = @json((string) $seuilMoyen);

    if (!modalEl || modalEl.dataset.gappAffectationInit === '1') {
        return;
    }
    modalEl.dataset.gappAffectationInit = '1';

    const STORAGE_BLOCAGE_KEY = 'affectation_projet_seuil_blocage_minutes';
    const STORAGE_LIVE_KEY = 'affectation_projet_seuil_live_coding';
    let lastGroupeKey = undefined;
    let pendingGroupesReq = 0;

    function getAlpineComponent() {
        const xRoot = modalEl ? modalEl.querySelector('[x-data]') : null;
        if (!xRoot) return null;
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            return window.Alpine.$data(xRoot);
        }
        return xRoot._x_dataStack ? xRoot._x_dataStack[0] : null;
    }

    function enhanceSeuilBlocage() {
        if (!seuilBlocageEl || seuilBlocageEl.dataset.gappEnhanced === '1') return;
        seuilBlocageEl.dataset.gappEnhanced = '1';
        seuilBlocageEl.min = '1';

        const group = seuilBlocageEl.closest('.form-group');
        if (!group) return;

        if (!seuilBlocageEl.parentElement.classList.contains('input-group')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'input-group';
            seuilBlocageEl.parentNode.insertBefore(wrapper, seuilBlocageEl);
            wrapper.appendChild(seuilBlocageEl);

            const append = document.createElement('div');
            append.className = 'input-group-append';
            append.innerHTML = '<span class="input-group-text">min</span>';
            wrapper.appendChild(append);

            const helper = document.createElement('small');
            helper.className = 'form-text text-muted mt-1 d-flex justify-content-between align-items-center';
            helper.innerHTML =
                '<span>Moyenne du système : <strong>' + seuilMoyenVal + '</strong> min</span>' +
                '<button type="button" class="btn btn-xs btn-outline-secondary ml-2" data-gapp-apply-moyenne="1">' +
                '<i class="fas fa-undo-alt"></i> Utiliser la moyenne</button>';
            wrapper.insertAdjacentElement('afterend', helper);

            const btn = helper.querySelector('[data-gapp-apply-moyenne]');
            if (btn) {
                btn.addEventListener('click', () => {
                    localStorage.setItem(STORAGE_BLOCAGE_KEY, seuilMoyenVal);
                    const alpine = getAlpineComponent();
                    if (alpine && alpine.form) {
                        alpine.form.seuil_blocage_minutes = seuilMoyenVal;
                    }
                    seuilBlocageEl.value = seuilMoyenVal;
                    seuilBlocageEl.dispatchEvent(new Event('input', { bubbles: true }));
                });
            }
        }

        seuilBlocageEl.addEventListener('input', function() {
            if (this.value) {
                localStorage.setItem(STORAGE_BLOCAGE_KEY, this.value);
            }
        });
    }

    function enhanceSeuilLiveCoding() {
        if (!seuilLiveEl || seuilLiveEl.dataset.gappEnhanced === '1') return;
        seuilLiveEl.dataset.gappEnhanced = '1';
        seuilLiveEl.min = '1';
        seuilLiveEl.max = '100';

        const group = seuilLiveEl.closest('.form-group');
        if (!group) return;

        if (!seuilLiveEl.parentElement.classList.contains('input-group')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'input-group';
            seuilLiveEl.parentNode.insertBefore(wrapper, seuilLiveEl);
            wrapper.appendChild(seuilLiveEl);

            const append = document.createElement('div');
            append.className = 'input-group-append';
            append.innerHTML = '<span class="input-group-text">%</span>';
            wrapper.appendChild(append);

            const helper = document.createElement('small');
            helper.className = 'form-text text-muted mt-1';
            helper.textContent = 'Pourcentage par défaut de réalisation requis pour lancer le Live coding sur ce groupe (défaut : 50%).';
            wrapper.insertAdjacentElement('afterend', helper);
        }

        seuilLiveEl.addEventListener('input', function() {
            if (this.value) {
                localStorage.setItem(STORAGE_LIVE_KEY, this.value);
            }
        });
    }

    function applySelectOptions(selectEl, items, desiredValue, labelFn) {
        if (!selectEl) return;
        const $ = window.jQuery;
        const placeholder = selectEl.dataset.placeholder || 'Sélectionnez une option';
        const fragment = document.createDocumentFragment();

        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = placeholder;
        fragment.appendChild(emptyOpt);

        const valid = new Set();
        (items || []).forEach((item) => {
            const val = String(item.id ?? '');
            valid.add(val);
            const opt = document.createElement('option');
            opt.value = val;
            opt.textContent = String(labelFn(item, val));
            fragment.appendChild(opt);
        });

        const desired = desiredValue !== null && desiredValue !== undefined ? String(desiredValue) : '';
        const nextVal = desired !== '' && valid.has(desired) ? desired : '';

        selectEl.dataset.gappSyncing = '1';
        selectEl.innerHTML = '';
        selectEl.appendChild(fragment);
        selectEl.value = nextVal;
        if ($ && $.fn && $.fn.select2 && $(selectEl).data('select2')) {
            $(selectEl).val(nextVal).trigger('change');
        }
        delete selectEl.dataset.gappSyncing;
    }

    async function loadGroupesForProjet(projetId, affectationId, desiredGroupeId) {
        if (!groupeEl) return;
        const key = String(projetId || '') + ':' + String(affectationId || '');
        if (lastGroupeKey === key) return;
        lastGroupeKey = key;

        const reqId = ++pendingGroupesReq;
        const params = new URLSearchParams();
        if (projetId) params.set('projet_id', String(projetId));
        if (affectationId) params.set('affectation_id', String(affectationId));

        try {
            const res = await fetch(groupesByProjetUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok || reqId !== pendingGroupesReq) return;
            const data = await res.json();
            applySelectOptions(
                groupeEl,
                Array.isArray(data.items) ? data.items : [],
                desiredGroupeId,
                (item, val) => item.label ?? val
            );
        } catch (err) {
            console.warn('Chargement groupesByProjet impossible:', err);
        }
    }

    async function loadSousGroupesForGroupe(groupeId, desiredSousGroupeId) {
        if (!sousGroupeEl) return;
        if (!groupeId) {
            applySelectOptions(sousGroupeEl, [], '', (item, val) => item.toString ?? item.nom ?? val);
            return;
        }
        const params = new URLSearchParams({ filter: 'groupe_id', value: String(groupeId) });
        try {
            const res = await fetch(sousGroupesGetDataUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const items = await res.json();
            applySelectOptions(
                sousGroupeEl,
                Array.isArray(items) ? items : [],
                desiredSousGroupeId,
                (item, val) => item.toString ?? item.nom ?? val
            );
        } catch (err) {
            console.warn('Chargement sousGroupes impossible:', err);
        }
    }

    function applyStoredDefaultsOnCreate() {
        const alpine = getAlpineComponent();
        if (!alpine || alpine.mode !== 'create' || !alpine.form) return;

        const storedBlocage = localStorage.getItem(STORAGE_BLOCAGE_KEY);
        if (storedBlocage !== null && storedBlocage.trim() !== '') {
            alpine.form.seuil_blocage_minutes = storedBlocage;
            if (seuilBlocageEl) seuilBlocageEl.value = storedBlocage;
        }

        const storedLive = localStorage.getItem(STORAGE_LIVE_KEY);
        if (storedLive !== null && storedLive.trim() !== '') {
            alpine.form.seuil_live_coding = storedLive;
            if (seuilLiveEl) seuilLiveEl.value = storedLive;
        }
    }

    enhanceSeuilBlocage();
    enhanceSeuilLiveCoding();

    if (projetEl) {
        const onProjetChange = () => {
            if (projetEl.dataset.gappSyncing === '1') return;
            const alpine = getAlpineComponent();
            const affectationId = alpine && alpine.mode === 'edit' ? alpine.editId : '';
            lastGroupeKey = undefined;
            loadGroupesForProjet(projetEl.value, affectationId, '');
        };
        projetEl.addEventListener('change', onProjetChange);
        if (window.jQuery) {
            window.jQuery(projetEl).on('change.select2', onProjetChange);
        }
    }

    if (groupeEl) {
        const onGroupeChange = () => {
            if (groupeEl.dataset.gappSyncing === '1') return;
            loadSousGroupesForGroupe(groupeEl.value, '');
        };
        groupeEl.addEventListener('change', onGroupeChange);
        if (window.jQuery) {
            window.jQuery(groupeEl).on('change.select2', onGroupeChange);
        }
    }

    window.addEventListener('gapp:open-create', (event) => {
        if (event?.detail?.channel && event.detail.channel !== channelName) return;
        lastGroupeKey = undefined;
        setTimeout(() => {
            applyStoredDefaultsOnCreate();
            const alpine = getAlpineComponent();
            const pid = alpine?.form?.projet_id || projetEl?.value || '';
            loadGroupesForProjet(pid, '', alpine?.form?.groupe_id || '');
        }, 40);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (event?.detail?.channel && event.detail.channel !== channelName) return;
        lastGroupeKey = undefined;
        setTimeout(() => {
            const detailItem = event?.detail?.item || {};
            const alpine = getAlpineComponent();
            const pid = detailItem.projet_id ?? alpine?.form?.projet_id ?? projetEl?.value ?? '';
            const gid = detailItem.groupe_id ?? alpine?.form?.groupe_id ?? '';
            const sgid = detailItem.sous_groupe_id ?? alpine?.form?.sous_groupe_id ?? '';
            const affectationId = alpine && alpine.mode === 'edit' ? alpine.editId : (detailItem.id ?? '');
            loadGroupesForProjet(pid, affectationId, gid);
            loadSousGroupesForGroupe(gid, sgid);
        }, 40);
    });
})();
</script>
@endsection
