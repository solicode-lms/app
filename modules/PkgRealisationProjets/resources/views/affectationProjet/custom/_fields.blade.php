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
    const getSeuilBlocageEl = () => document.getElementById(`${prefix}_seuil_blocage_minutes`);
    const getSeuilLiveEl = () => document.getElementById(`${prefix}_seuil_live_coding`);
    const groupesByProjetUrl = @json(route('affectationProjets.groupesByProjet'));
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

    function syncSelectDisabled(selectEl) {
        if (!selectEl) return;
        const alpine = getAlpineComponent();
        const fieldName = (selectEl.getAttribute('name') || '').replace(/\[\]$/, '');
        const lockedByAlpine = Boolean(alpine && fieldName && typeof alpine.isLocked === 'function' && alpine.isLocked(fieldName));
        const readOnlyByAlpine = Boolean(alpine && fieldName && typeof alpine.isReadOnly === 'function' && alpine.isReadOnly(fieldName));
        selectEl.disabled = Boolean(selectEl.disabled || lockedByAlpine || readOnlyByAlpine);
        if (selectEl._auiBridge && typeof selectEl._auiBridge.syncDisabled === 'function') {
            selectEl._auiBridge.syncDisabled();
        }
    }

    function enhanceSeuilBlocage() {
        const seuilBlocageEl = getSeuilBlocageEl();
        if (!seuilBlocageEl || seuilBlocageEl.dataset.gappEnhanced === '1') return;
        seuilBlocageEl.dataset.gappEnhanced = '1';
        seuilBlocageEl.min = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'flex items-center gap-1.5';
        seuilBlocageEl.parentNode.insertBefore(wrapper, seuilBlocageEl);
        seuilBlocageEl.classList.add('flex-1', 'min-w-0');
        wrapper.appendChild(seuilBlocageEl);

        const suffix = document.createElement('span');
        suffix.className = 'aui-badge aui-badge-neutral shrink-0 px-2.5 py-1.5 text-xs font-semibold';
        suffix.textContent = 'min';
        wrapper.appendChild(suffix);

        const helper = document.createElement('div');
        helper.className = 'aui-help mt-1 flex flex-wrap items-center justify-between gap-2';
        helper.innerHTML =
            '<span>Moyenne du système : <strong>' + seuilMoyenVal + '</strong> min</span>' +
            '<button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" data-gapp-apply-moyenne="1">' +
            '<i class="fas fa-undo-alt"></i> <span>Utiliser la moyenne</span></button>';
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

    function enhanceSeuilLiveCoding() {
        const seuilLiveEl = getSeuilLiveEl();
        if (!seuilLiveEl || seuilLiveEl.dataset.gappEnhanced === '1') return;
        seuilLiveEl.dataset.gappEnhanced = '1';
        seuilLiveEl.min = '1';
        seuilLiveEl.max = '100';

        const wrapper = document.createElement('div');
        wrapper.className = 'flex items-center gap-1.5';
        seuilLiveEl.parentNode.insertBefore(wrapper, seuilLiveEl);
        seuilLiveEl.classList.add('flex-1', 'min-w-0');
        wrapper.appendChild(seuilLiveEl);

        const suffix = document.createElement('span');
        suffix.className = 'aui-badge aui-badge-neutral shrink-0 px-2.5 py-1.5 text-xs font-semibold';
        suffix.textContent = '%';
        wrapper.appendChild(suffix);

        const helper = document.createElement('p');
        helper.className = 'aui-help mt-1';
        helper.textContent = 'Pourcentage par défaut de réalisation requis pour lancer le Live coding sur ce groupe (défaut : 50%).';
        wrapper.insertAdjacentElement('afterend', helper);
    }

    function applySelectOptions(selectEl, items, desiredValue, labelFn) {
        if (!selectEl) return '';
        const normalized = (items || []).map((item) => {
            const val = String(item.id ?? '');
            return { id: val, label: String(labelFn(item, val)) };
        });
        const desired = desiredValue !== null && desiredValue !== undefined ? String(desiredValue) : '';
        let nextVal = '';

        if (window.GappUI?.Select2Adapter?.updateOptions) {
            const res = window.GappUI.Select2Adapter.updateOptions(selectEl, normalized, desired);
            nextVal = Array.isArray(res) ? (res[0] ?? '') : String(res ?? '');
        } else {
            const valid = new Set(normalized.map((i) => i.id));
            nextVal = desired !== '' && valid.has(desired) ? desired : '';
            const fragment = document.createDocumentFragment();
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = selectEl.dataset.placeholder || 'Sélectionnez une option';
            fragment.appendChild(emptyOpt);
            normalized.forEach((item) => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.label;
                fragment.appendChild(opt);
            });
            selectEl.dataset.gappSyncing = '1';
            selectEl.innerHTML = '';
            selectEl.appendChild(fragment);
            selectEl.value = nextVal;
            delete selectEl.dataset.gappSyncing;
        }

        syncSelectDisabled(selectEl);

        const alpine = getAlpineComponent();
        const fieldName = (selectEl.getAttribute('name') || '').replace(/\[\]$/, '');
        if (alpine && alpine.form && fieldName) {
            alpine.form[fieldName] = nextVal === '' ? '' : (/^\d+$/.test(nextVal) ? Number(nextVal) : nextVal);
        }

        return nextVal;
    }

    async function loadGroupesForProjet(projetId, affectationId, desiredGroupeId) {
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

            applySelectOptions(
                getGroupeEl(),
                items,
                resolvedDesired,
                (item, val) => item.label ?? val
            );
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

    modalEl.addEventListener('input', (event) => {
        if (event.target?.id === `${prefix}_seuil_blocage_minutes` && event.target.value) {
            localStorage.setItem(STORAGE_BLOCAGE_KEY, event.target.value);
        }
        if (event.target?.id === `${prefix}_seuil_live_coding` && event.target.value) {
            localStorage.setItem(STORAGE_LIVE_KEY, event.target.value);
        }
    });

    modalEl.addEventListener('change', (event) => {
        if (event.target?.id === `${prefix}_projet_id`) {
            if (event.target.dataset.gappSyncing === '1') return;
            const alpine = getAlpineComponent();
            const affectationId = alpine && alpine.mode === 'edit' ? (alpine.entityId || '') : '';
            lastGroupeKey = undefined;
            loadGroupesForProjet(event.target.value, affectationId, '');
        }
    });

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
            const affectationId = alpine && alpine.mode === 'edit' ? (alpine.entityId ?? '') : (detailItem.id ?? '');
            loadGroupesForProjet(pid, affectationId, gid);
        }, 40);
    });
})();
</script>
@endsection
