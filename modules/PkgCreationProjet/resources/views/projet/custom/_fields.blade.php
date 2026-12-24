@extends('PkgCreationProjet::projet._fields')

@section('projet-form')
@parent
@php
    $channel = $channel ?? 'projet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;

    $resolvedUserPreferences = $projetUserPreferences ?? null;
    if ($resolvedUserPreferences === null) {
        $authUserId = (int) (\Illuminate\Support\Facades\Auth::id() ?? 0);
        $savedParams = $authUserId > 0
            ? app(\Modules\Core\Services\UserPackageParametreService::class)->getParametres($authUserId, 'PkgCreationProjet')
            : [];
        $resolvedUserPreferences = [
            'is_auto_insert_chapitres' => (bool) ($savedParams['is_auto_insert_chapitres'] ?? false),
            'is_auto_calcule_note_realisation' => (bool) ($savedParams['is_auto_calcule_note_realisation'] ?? false),
        ];
    }

    $resolvedGroupesByFiliere = $formateurGroupesByFiliere ?? ($groupes ?? collect())
        ->groupBy('filiere_id')
        ->mapWithKeys(static fn ($items, $filiereId) => [
            (string) $filiereId => $items->map(static fn ($g) => [
                'id' => (int) $g->id,
                'toString' => (string) $g,
            ])->values()->all(),
        ])
        ->all();

    $resolvedSessionMap = $sessionFormationsMap ?? ($sessionFormations ?? collect())
        ->mapWithKeys(static fn ($s) => [
            (string) $s->id => [
                'id' => (int) $s->id,
                'titre' => (string) ($s->titre ?? ''),
                'description_projet' => (string) ($s->description_projet ?? ''),
                'contraintes_projet' => (string) ($s->contraintes_projet ?? ''),
                'filiere_id' => $s->filiere_id ? (int) $s->filiere_id : null,
            ],
        ])
        ->all();
@endphp
<script>
(function() {
    const channelName = @json($channel);
    const modalId = @json($modalIdPrefix . '-form-modal');
    const filiereId = @json($modalIdPrefix . '_filiere_id');
    const groupeId = @json($modalIdPrefix . '_groupe_id');
    const sessionId = @json($modalIdPrefix . '_session_formation_id');
    const travailId = @json($modalIdPrefix . '_travail_a_faire');
    const critereId = @json($modalIdPrefix . '_critere_de_travail');
    const modalEl = document.getElementById(modalId);
    const getFiliereEl = () => document.getElementById(filiereId);
    const getGroupeEl = () => document.getElementById(groupeId);
    const getSessionEl = () => document.getElementById(sessionId);
    const getTravailEl = () => document.getElementById(travailId);
    const getCritereEl = () => document.getElementById(critereId);
    const sessionsGetDataUrl = @json(route('sessionFormations.getData'));
    const sessionShowBaseUrl = @json(route('sessionFormations.show', ['sessionFormation' => ':id']));
    const groupesByFiliere = @json($resolvedGroupesByFiliere);
    const sessionFormationsMap = @json($resolvedSessionMap);
    let userPreferences = @json($resolvedUserPreferences);

    if (!modalEl || modalEl.dataset.gappProjetInit === '1') {
        return;
    }
    modalEl.dataset.gappProjetInit = '1';

    const initSessionEl = getSessionEl();
    const initGroupeEl = getGroupeEl();
    const initialSessions = initSessionEl
        ? Array.from(initSessionEl.options).filter((o) => o.value !== '').map((o) => ({ id: o.value, toString: o.textContent.trim() }))
        : [];
    const initialGroupes = initGroupeEl
        ? Array.from(initGroupeEl.options).filter((o) => o.value !== '').map((o) => ({ id: o.value, toString: o.textContent.trim() }))
        : [];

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
        syncSelect2Disabled(selectEl);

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
        syncSelect2Disabled(selectEl);
    }

    function syncSummernoteField(textareaEl, htmlValue) {
        if (!textareaEl) return;
        const $ = window.jQuery;
        if ($ && $.fn && typeof $.fn.summernote === 'function' && $(textareaEl).data('summernote')) {
            textareaEl.dataset.gappSyncing = '1';
            $(textareaEl).summernote('code', htmlValue || '');
            delete textareaEl.dataset.gappSyncing;
        } else {
            textareaEl.value = htmlValue || '';
        }
    }

    async function applySessionSelection(sessionId) {
        const alpine = getAlpineComponent();
        if (!alpine || alpine.mode !== 'create' || !sessionId) {
            return;
        }

        const key = String(sessionId);
        let sessionData = sessionFormationsMap[key] || null;

        if (!sessionData) {
            try {
                const url = sessionShowBaseUrl.replace(':id', encodeURIComponent(key));
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (res.ok) {
                    const payload = await res.json();
                    sessionData = payload?.item || payload || null;
                    if (sessionData) {
                        sessionFormationsMap[key] = sessionData;
                    }
                }
            } catch (err) {
                console.warn('Chargement de la session sélectionnée impossible:', err);
            }
        }

        if (!sessionData) return;

        alpine.form.titre = sessionData.titre || '';
        alpine.form.travail_a_faire = sessionData.description_projet || '';
        alpine.form.critere_de_travail = sessionData.contraintes_projet || '';

        if (sessionData.filiere_id && !alpine.form.filiere_id) {
            alpine.form.filiere_id = Number(sessionData.filiere_id);
            setSelectValue(getFiliereEl(), sessionData.filiere_id);
        }

        syncSummernoteField(getTravailEl(), alpine.form.travail_a_faire);
        syncSummernoteField(getCritereEl(), alpine.form.critere_de_travail);
    }

    async function refreshDependentsByFiliere(filiereId, preserveValues = false) {
        const key = String(filiereId || '');
        const sessionEl = getSessionEl();
        const groupeEl = getGroupeEl();
        if (!key) {
            lastLoadedFiliere = undefined;
            applySelectOptions(sessionEl, [], '');
            applySelectOptions(groupeEl, initialGroupes, preserveValues ? (getAlpineComponent()?.form?.groupe_id ?? '') : '');
            return;
        }
        if (lastLoadedFiliere === key && preserveValues) {
            return;
        }
        lastLoadedFiliere = key;

        const alpine = getAlpineComponent();
        const desiredSession = preserveValues ? (alpine?.form?.session_formation_id ?? sessionEl?.value ?? '') : '';
        const desiredGroupe = preserveValues ? (alpine?.form?.groupe_id ?? groupeEl?.value ?? '') : '';

        // Groupes et sessions filtrés immédiatement en local (0 ms), puis confirmés via l'API sessions
        const scopedGroupes = Array.isArray(groupesByFiliere[key]) ? groupesByFiliere[key] : [];
        const fallbackGroupe = (!desiredGroupe && scopedGroupes.length === 1) ? scopedGroupes[0].id : desiredGroupe;
        applySelectOptions(groupeEl, scopedGroupes, fallbackGroupe);

        const localScopedSessions = initialSessions.filter((s) => {
            const meta = sessionFormationsMap[String(s.id)];
            return meta && meta.filiere_id !== null && String(meta.filiere_id) === key;
        });
        applySelectOptions(sessionEl, localScopedSessions, desiredSession);

        const params = new URLSearchParams({ filter: 'filiere_id', value: key }).toString();
        try {
            const resSessions = await fetch(sessionsGetDataUrl + '?' + params, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (resSessions.ok) {
                const sessions = await resSessions.json();
                const list = Array.isArray(sessions) ? sessions : [];
                list.forEach((s) => {
                    if (s && s.id !== undefined) {
                        sessionFormationsMap[String(s.id)] = {
                            id: Number(s.id),
                            titre: String(s.titre ?? ''),
                            description_projet: String(s.description_projet ?? ''),
                            contraintes_projet: String(s.contraintes_projet ?? ''),
                            filiere_id: s.filiere_id ? Number(s.filiere_id) : null,
                        };
                    }
                });
                applySelectOptions(getSessionEl(), list, desiredSession);
            }
        } catch (err) {
            console.warn('Chargement des sessions de la filière impossible:', err);
        }
    }

    const $ = window.jQuery;
    if ($ && $.fn) {
        $(modalEl).on('select2:select select2:clear change', `#${sessionId}`, function() {
            const sessionEl = this;
            if (sessionEl.dataset.gappSyncing === '1') return;
            const alpine = getAlpineComponent();
            const rawVal = $(sessionEl).val();
            const nextVal = (rawVal === '' || rawVal === null || rawVal === undefined)
                ? ''
                : (/^\d+$/.test(String(rawVal)) ? Number(rawVal) : rawVal);

            if (alpine && alpine.form) {
                alpine.form.session_formation_id = nextVal;
            }
            if (nextVal !== '') {
                applySessionSelection(nextVal);
            }
        });

        $(modalEl).on('select2:select select2:clear change', `#${filiereId}`, function() {
            const filiereEl = this;
            if (filiereEl.dataset.gappSyncing === '1') return;
            const alpine = getAlpineComponent();
            const rawVal = $(filiereEl).val();
            if (alpine && alpine.form) {
                alpine.form.filiere_id = (rawVal === '' || rawVal === null || rawVal === undefined)
                    ? ''
                    : (/^\d+$/.test(String(rawVal)) ? Number(rawVal) : rawVal);
            }
            if (alpine && alpine.mode === 'create') {
                lastLoadedFiliere = undefined;
                refreshDependentsByFiliere(rawVal, false);
            }
        });
    }

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastLoadedFiliere = undefined;
        const defaults = event.detail?.defaults || {};
        const hasDefaultFiliere = defaults.filiere_id !== undefined && defaults.filiere_id !== null && String(defaults.filiere_id) !== '';
        const hasDefaultGroupe = defaults.groupe_id !== undefined && defaults.groupe_id !== null && String(defaults.groupe_id) !== '';

        // Filtrage synchrone immédiat des sessions dès l'ouverture (évite toute fuite d'une autre filière)
        const immediateFid = hasDefaultFiliere ? String(defaults.filiere_id) : '';
        if (immediateFid) {
            const immediateSessions = initialSessions.filter((s) => {
                const meta = sessionFormationsMap[String(s.id)];
                return meta && meta.filiere_id !== null && String(meta.filiere_id) === immediateFid;
            });
            applySelectOptions(getSessionEl(), immediateSessions, '');
        } else {
            applySelectOptions(getSessionEl(), [], '');
        }

        setTimeout(() => {
            const alpine = getAlpineComponent();
            const filiereEl = getFiliereEl();
            const groupeEl = getGroupeEl();
            const sessionEl = getSessionEl();

            if (alpine && alpine.form) {
                alpine.form.is_auto_insert_chapitres = Boolean(userPreferences.is_auto_insert_chapitres);
                alpine.form.is_auto_calcule_note_realisation = Boolean(userPreferences.is_auto_calcule_note_realisation);
                alpine.form.session_formation_id = '';
                alpine.form.titre = '';
                alpine.form.travail_a_faire = '';
                alpine.form.critere_de_travail = '';

                if (hasDefaultFiliere) {
                    alpine.form.filiere_id = Number(defaults.filiere_id) || defaults.filiere_id;
                    setSelectValue(filiereEl, defaults.filiere_id);
                } else {
                    alpine.form.filiere_id = '';
                    setSelectValue(filiereEl, '');
                }

                if (hasDefaultGroupe) {
                    alpine.form.groupe_id = Number(defaults.groupe_id) || defaults.groupe_id;
                    setSelectValue(groupeEl, defaults.groupe_id);
                } else {
                    alpine.form.groupe_id = '';
                    setSelectValue(groupeEl, '');
                }
            }

            syncSummernoteField(getTravailEl(), '');
            syncSummernoteField(getCritereEl(), '');

            [filiereEl, groupeEl, sessionEl].forEach((el) => {
                syncSelect2Disabled(el);
            });

            const fid = alpine?.form?.filiere_id || filiereEl?.value || '';
            if (fid) {
                refreshDependentsByFiliere(fid, true);
            } else {
                applySelectOptions(groupeEl, initialGroupes, '');
                applySelectOptions(sessionEl, [], '');
            }
        }, 40);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        setTimeout(() => {
            const alpine = getAlpineComponent();
            applySelectOptions(getSessionEl(), initialSessions, alpine?.form?.session_formation_id ?? '');
            applySelectOptions(getGroupeEl(), initialGroupes, alpine?.form?.groupe_id ?? '');
            syncSelect2Disabled(getFiliereEl());
            syncSelect2Disabled(getGroupeEl());
            syncSelect2Disabled(getSessionEl());
        }, 40);
    });

    window.addEventListener('gapp:saved', (event) => {
        if (!matchesChannel(event.detail)) return;
        if (event.detail?.mode === 'create' && event.detail?.item) {
            userPreferences = {
                is_auto_insert_chapitres: Boolean(event.detail.item.is_auto_insert_chapitres),
                is_auto_calcule_note_realisation: Boolean(event.detail.item.is_auto_calcule_note_realisation),
            };
            setTimeout(() => {
                [getFiliereEl(), getGroupeEl(), getSessionEl()].forEach((el) => {
                    syncSelect2Disabled(el);
                });
            }, 30);
        }
    });
})();
</script>
@endsection
