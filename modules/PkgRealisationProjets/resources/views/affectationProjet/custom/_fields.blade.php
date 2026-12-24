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
    const modalId = @json($modalIdPrefix . '-form-modal');
    const prefix = @json($modalIdPrefix);
    const modalEl = document.getElementById(modalId);
    const getProjetEl = () => document.getElementById(`${prefix}_projet_id`);
    const getGroupeEl = () => document.getElementById(`${prefix}_groupe_id`);
    const getSousGroupeEl = () => document.getElementById(`${prefix}_sous_groupe_id`);
    const getSeuilBlocageEl = () => document.getElementById(`${prefix}_seuil_blocage_minutes`);
    const getSeuilLiveEl = () => document.getElementById(`${prefix}_seuil_live_coding`);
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

    function matchesChannel(detail) {
        if (!detail) return true;
        return detail.channel ? detail.channel === channelName : detail.entity === 'affectationProjet';
    }

    function getAlpineComponent() {
        const xRoot = modalEl ? modalEl.querySelector('[x-data]') : null;
        if (!xRoot) return null;
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            return window.Alpine.$data(xRoot);
        }
        return xRoot._x_dataStack ? xRoot._x_dataStack[0] : null;
    }

    function syncSelect2Disabled(selectEl) {
        if (!selectEl) return;
        const $ = window.jQuery;
        const alpine = getAlpineComponent();
        const fieldName = (selectEl.getAttribute('name') || '').replace(/\[\]$/, '');
        const lockedByAlpine = Boolean(alpine && fieldName && typeof alpine.isLocked === 'function' && alpine.isLocked(fieldName));
        const readOnlyByAlpine = Boolean(alpine && fieldName && typeof alpine.isReadOnly === 'function' && alpine.isReadOnly(fieldName));
        const isDisabled = Boolean(selectEl.disabled || lockedByAlpine || readOnlyByAlpine);
        selectEl.disabled = isDisabled;

        if ($ && $.fn && $.fn.select2 && $(selectEl).data('select2')) {
            const $select = $(selectEl);
            $select.prop('disabled', isDisabled);
            const select2Instance = $select.data('select2');
            if (select2Instance?.options && typeof select2Instance.options.set === 'function') {
                select2Instance.options.set('disabled', isDisabled);
            }
            const container = selectEl.nextElementSibling;
            if (container && container.classList.contains('select2-container')) {
                container.classList.toggle('select2-container--disabled', isDisabled);
                const selection = container.querySelector('.select2-selection');
                if (selection) {
                    selection.setAttribute('aria-disabled', isDisabled ? 'true' : 'false');
                }
            }
        }
    }

    function enhanceSeuilBlocage() {
        const seuilBlocageEl = getSeuilBlocageEl();
        if (!seuilBlocageEl || seuilBlocageEl.dataset.gappEnhanced === '1') return;
        seuilBlocageEl.dataset.gappEnhanced = '1';
        seuilBlocageEl.min = '1';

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
                    const el = getSeuilBlocageEl();
                    if (alpine && alpine.form) {
                        alpine.form.seuil_blocage_minutes = seuilMoyenVal;
                    }
                    if (el) {
                        el.value = seuilMoyenVal;
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                });
            }
        }
    }

    function enhanceSeuilLiveCoding() {
        const seuilLiveEl = getSeuilLiveEl();
        if (!seuilLiveEl || seuilLiveEl.dataset.gappEnhanced === '1') return;
        seuilLiveEl.dataset.gappEnhanced = '1';
        seuilLiveEl.min = '1';
        seuilLiveEl.max = '100';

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
    }

    function applySelectOptions(selectEl, items, desiredValue, labelFn) {
        if (!selectEl) return '';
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
            $(selectEl).val(nextVal).trigger('change.select2');
        }
        delete selectEl.dataset.gappSyncing;
        syncSelect2Disabled(selectEl);

        const alpine = getAlpineComponent();
        const fieldName = (selectEl.getAttribute('name') || '').replace(/\[\]$/, '');
        if (alpine && alpine.form && fieldName) {
            alpine.form[fieldName] = nextVal === '' ? '' : (/^\d+$/.test(nextVal) ? Number(nextVal) : nextVal);
        }

        return nextVal;
    }

    async function loadSousGroupesForGroupe(groupeId, desiredSousGroupeId) {
        const sousGroupeEl = getSousGroupeEl();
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
                getSousGroupeEl(),
                Array.isArray(items) ? items : [],
                desiredSousGroupeId,
                (item, val) => item.toString ?? item.nom ?? val
            );
        } catch (err) {
            console.warn('Chargement sousGroupes impossible:', err);
        }
    }

    async function loadGroupesForProjet(projetId, affectationId, desiredGroupeId, desiredSousGroupeId = '') {
        const groupeEl = getGroupeEl();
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
            const items = Array.isArray(data.items) ? data.items : [];
            const resolvedDesired = (desiredGroupeId !== null && desiredGroupeId !== undefined && String(desiredGroupeId) !== '')
                ? desiredGroupeId
                : (data.default_groupe_id ?? '');

            const appliedGroupe = applySelectOptions(
                getGroupeEl(),
                items,
                resolvedDesired,
                (item, val) => item.label ?? val
            );
            if (appliedGroupe) {
                loadSousGroupesForGroupe(appliedGroupe, desiredSousGroupeId);
            } else {
                applySelectOptions(getSousGroupeEl(), [], '', (item, val) => item.toString ?? item.nom ?? val);
            }
        } catch (err) {
            console.warn('Chargement groupesByProjet impossible:', err);
        }
    }

    function applyStoredDefaultsOnCreate() {
        const alpine = getAlpineComponent();
        if (!alpine || alpine.mode !== 'create' || !alpine.form) return;

        const storedBlocage = localStorage.getItem(STORAGE_BLOCAGE_KEY);
        const seuilBlocageEl = getSeuilBlocageEl();
        if (storedBlocage !== null && storedBlocage.trim() !== '') {
            alpine.form.seuil_blocage_minutes = storedBlocage;
            if (seuilBlocageEl) seuilBlocageEl.value = storedBlocage;
        }

        const storedLive = localStorage.getItem(STORAGE_LIVE_KEY);
        const seuilLiveEl = getSeuilLiveEl();
        if (storedLive !== null && storedLive.trim() !== '') {
            alpine.form.seuil_live_coding = storedLive;
            if (seuilLiveEl) seuilLiveEl.value = storedLive;
        }
    }

    function enhanceAll() {
        enhanceSeuilBlocage();
        enhanceSeuilLiveCoding();
    }

    document.addEventListener('DOMContentLoaded', enhanceAll);

    const $ = window.jQuery;
    if ($ && $.fn) {
        $(modalEl).on('input', `#${prefix}_seuil_blocage_minutes`, function() {
            if (this.value) localStorage.setItem(STORAGE_BLOCAGE_KEY, this.value);
        });
        $(modalEl).on('input', `#${prefix}_seuil_live_coding`, function() {
            if (this.value) localStorage.setItem(STORAGE_LIVE_KEY, this.value);
        });

        $(modalEl).on('select2:select select2:clear change', `#${prefix}_projet_id`, function() {
            if (this.dataset.gappSyncing === '1') return;
            const alpine = getAlpineComponent();
            const affectationId = alpine && alpine.mode === 'edit' ? (alpine.entityId || '') : '';
            lastGroupeKey = undefined;
            loadGroupesForProjet($(this).val(), affectationId, '');
        });

        $(modalEl).on('select2:select select2:clear change', `#${prefix}_groupe_id`, function() {
            if (this.dataset.gappSyncing === '1') return;
            loadSousGroupesForGroupe($(this).val(), '');
        });
    }

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastGroupeKey = undefined;
        setTimeout(() => {
            enhanceAll();
            applyStoredDefaultsOnCreate();
            const alpine = getAlpineComponent();
            const pid = alpine?.form?.projet_id || getProjetEl()?.value || '';
            loadGroupesForProjet(pid, '', alpine?.form?.groupe_id || '');
        }, 40);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastGroupeKey = undefined;
        setTimeout(() => {
            enhanceAll();
            const detailItem = event?.detail?.item || {};
            const alpine = getAlpineComponent();
            const pid = detailItem.projet_id ?? alpine?.form?.projet_id ?? getProjetEl()?.value ?? '';
            const gid = detailItem.groupe_id ?? alpine?.form?.groupe_id ?? '';
            const sgid = detailItem.sous_groupe_id ?? alpine?.form?.sous_groupe_id ?? '';
            const affectationId = alpine && alpine.mode === 'edit' ? (alpine.entityId ?? '') : (detailItem.id ?? '');
            loadGroupesForProjet(pid, affectationId, gid, sgid);
        }, 40);
    });
})();
</script>
@endsection
