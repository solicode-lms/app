@extends('PkgCreationProjet::projet._fields')

@section('projet-form')
@parent
@php
    $channel = $channel ?? 'projet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
@endphp
<script>
(function() {
    const channelName = @json($channel);
    const modalEl = document.getElementById(@json($modalIdPrefix . '-form-modal'));
    const filiereEl = document.getElementById(@json($modalIdPrefix . '_filiere_id'));
    const groupeEl = document.getElementById(@json($modalIdPrefix . '_groupe_id'));
    const sessionEl = document.getElementById(@json($modalIdPrefix . '_session_formation_id'));
    const sessionsGetDataUrl = @json(route('sessionFormations.getData'));
    const groupesGetDataUrl = @json(route('groupes.getData'));

    if (!modalEl || modalEl.dataset.gappProjetInit === '1') {
        return;
    }
    modalEl.dataset.gappProjetInit = '1';

    let lastLoadedFiliere = undefined;

    function getAlpineComponent() {
        const xRoot = modalEl ? modalEl.querySelector('[x-data]') : null;
        if (!xRoot) return null;
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            return window.Alpine.$data(xRoot);
        }
        return xRoot._x_dataStack ? xRoot._x_dataStack[0] : null;
    }

    function matchesChannel(detail) {
        if (!detail) return true;
        return detail.channel ? detail.channel === channelName : detail.entity === 'projet';
    }

    function setFieldDisabled(el, disabled) {
        if (!el) return;
        el.disabled = Boolean(disabled);
        const $ = window.jQuery;
        if ($ && $.fn && $.fn.select2 && $(el).data('select2')) {
            $(el).prop('disabled', Boolean(disabled));
        }
    }

    function syncImmutableFieldsForMode() {
        const alpine = getAlpineComponent();
        const isEdit = alpine && alpine.mode === 'edit';
        [
            [filiereEl, 'filiere_id'],
            [groupeEl, 'groupe_id'],
            [sessionEl, 'session_formation_id'],
        ].forEach(([el, field]) => {
            if (!el) return;
            const lockedByContext = alpine && typeof alpine.isLocked === 'function' ? alpine.isLocked(field) : false;
            setFieldDisabled(el, isEdit || lockedByContext);
        });
    }

    function applySelectOptions(selectEl, items, desiredValue) {
        if (!selectEl) return;
        const $ = window.jQuery;
        const placeholder = selectEl.dataset.placeholder || 'Sélectionnez une option';
        const fragment = document.createDocumentFragment();

        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = placeholder;
        fragment.appendChild(emptyOpt);

        const validValues = new Set();
        (items || []).forEach((item) => {
            const val = String(item.id ?? '');
            validValues.add(val);
            const opt = document.createElement('option');
            opt.value = val;
            opt.textContent = String(item.toString ?? item.code ?? item.titre ?? item.nom ?? val);
            fragment.appendChild(opt);
        });

        const desired = desiredValue !== null && desiredValue !== undefined ? String(desiredValue) : '';
        const nextVal = desired !== '' && validValues.has(desired) ? desired : '';

        selectEl.dataset.gappSyncing = '1';
        selectEl.innerHTML = '';
        selectEl.appendChild(fragment);
        selectEl.value = nextVal;
        if ($ && $.fn && $.fn.select2 && $(selectEl).data('select2')) {
            $(selectEl).val(nextVal).trigger('change.select2');
        }
        delete selectEl.dataset.gappSyncing;

        const alpine = getAlpineComponent();
        const fieldName = (selectEl.getAttribute('name') || '').replace(/\[\]$/, '');
        if (alpine && alpine.form && fieldName) {
            alpine.form[fieldName] = nextVal === '' ? '' : (/^\d+$/.test(nextVal) ? Number(nextVal) : nextVal);
        }
    }

    function setSelectValue(selectEl, value) {
        if (!selectEl) return;
        const $ = window.jQuery;
        const val = value !== null && value !== undefined ? String(value) : '';
        selectEl.dataset.gappSyncing = '1';
        selectEl.value = val;
        if ($ && $.fn && $.fn.select2 && $(selectEl).data('select2')) {
            $(selectEl).val(val).trigger('change.select2');
        }
        delete selectEl.dataset.gappSyncing;
    }

    async function refreshDependentsByFiliere(filiereId, preserveValues = false) {
        const key = String(filiereId || '');
        if (!key) {
            return;
        }
        if (lastLoadedFiliere === key && preserveValues) {
            return;
        }
        lastLoadedFiliere = key;

        const alpine = getAlpineComponent();
        const desiredSession = preserveValues ? (alpine?.form?.session_formation_id ?? sessionEl?.value ?? '') : '';
        const desiredGroupe = preserveValues ? (alpine?.form?.groupe_id ?? groupeEl?.value ?? '') : '';

        const params = new URLSearchParams({ filter: 'filiere_id', value: key }).toString();

        try {
            const [resSessions, resGroupes] = await Promise.all([
                fetch(sessionsGetDataUrl + '?' + params, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }),
                fetch(groupesGetDataUrl + '?' + params, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }),
            ]);

            if (resSessions.ok) {
                const sessions = await resSessions.json();
                applySelectOptions(sessionEl, Array.isArray(sessions) ? sessions : [], desiredSession);
            }
            if (resGroupes.ok) {
                const groupes = await resGroupes.json();
                applySelectOptions(groupeEl, Array.isArray(groupes) ? groupes : [], desiredGroupe);
            }
        } catch (err) {
            console.warn('Chargement cascade filière projet impossible:', err);
        }
    }

    const $ = window.jQuery;
    if ($ && $.fn) {
        if (sessionEl) {
            $(sessionEl).on('select2:select select2:clear', function() {
                if (sessionEl.dataset.gappSyncing === '1') return;
                setTimeout(() => {
                    sessionEl.dispatchEvent(new Event('change'));
                }, 0);
            });
        }

        if (filiereEl) {
            $(filiereEl).on('select2:select select2:clear', function() {
                if (filiereEl.dataset.gappSyncing === '1') return;
                const alpine = getAlpineComponent();
                if (alpine && alpine.mode === 'create') {
                    lastLoadedFiliere = undefined;
                    refreshDependentsByFiliere($(filiereEl).val(), false);
                }
                setTimeout(() => {
                    filiereEl.dispatchEvent(new Event('change'));
                }, 0);
            });
        }
    }

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastLoadedFiliere = undefined;
        const defaults = event.detail?.defaults || {};
        const hasDefaultGroupe = defaults.groupe_id !== undefined && defaults.groupe_id !== null && String(defaults.groupe_id) !== '';

        setTimeout(() => {
            syncImmutableFieldsForMode();
            const alpine = getAlpineComponent();

            if (!hasDefaultGroupe) {
                if (alpine && alpine.form) {
                    alpine.form.filiere_id = '';
                    alpine.form.groupe_id = '';
                    alpine.form.session_formation_id = '';
                }
                setSelectValue(filiereEl, '');
                setSelectValue(groupeEl, '');
                setSelectValue(sessionEl, '');
                return;
            }

            if (alpine && alpine.form) {
                if (defaults.filiere_id !== undefined && defaults.filiere_id !== null) {
                    alpine.form.filiere_id = Number(defaults.filiere_id) || defaults.filiere_id;
                    setSelectValue(filiereEl, defaults.filiere_id);
                }
                alpine.form.groupe_id = Number(defaults.groupe_id) || defaults.groupe_id;
                setSelectValue(groupeEl, defaults.groupe_id);
            }

            const fid = alpine?.form?.filiere_id || filiereEl?.value || '';
            if (fid) {
                refreshDependentsByFiliere(fid, true);
            }
        }, 40);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        setTimeout(syncImmutableFieldsForMode, 40);
    });

    window.addEventListener('gapp:open-bulk-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        setTimeout(syncImmutableFieldsForMode, 30);
    });
})();
</script>
@endsection
