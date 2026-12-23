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
    const modalEl = document.getElementById(@json($modalIdPrefix . '-form-modal'));
    const filiereEl = document.getElementById(@json($modalIdPrefix . '_filiere_id'));
    const groupeEl = document.getElementById(@json($modalIdPrefix . '_groupe_id'));
    const sessionEl = document.getElementById(@json($modalIdPrefix . '_session_formation_id'));
    const travailEl = document.getElementById(@json($modalIdPrefix . '_travail_a_faire'));
    const critereEl = document.getElementById(@json($modalIdPrefix . '_critere_de_travail'));
    const sessionsGetDataUrl = @json(route('sessionFormations.getData'));
    const sessionShowBaseUrl = @json(route('sessionFormations.show', ['sessionFormation' => ':id']));
    const groupesByFiliere = @json($resolvedGroupesByFiliere);
    const sessionFormationsMap = @json($resolvedSessionMap);
    let userPreferences = @json($resolvedUserPreferences);

    if (!modalEl || modalEl.dataset.gappProjetInit === '1') {
        return;
    }
    modalEl.dataset.gappProjetInit = '1';

    // Désactiver DataCalcul V1 sur Projet : le remplissage session s'exécute directement en V3
    [filiereEl, sessionEl].forEach((el) => {
        if (el) {
            el.removeAttribute('data-calcul');
        }
    });

    const initialSessions = sessionEl
        ? Array.from(sessionEl.options).filter((o) => o.value !== '').map((o) => ({ id: o.value, toString: o.textContent.trim() }))
        : [];
    const initialGroupes = groupeEl
        ? Array.from(groupeEl.options).filter((o) => o.value !== '').map((o) => ({ id: o.value, toString: o.textContent.trim() }))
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
            setSelectValue(filiereEl, sessionData.filiere_id);
        }

        syncSummernoteField(travailEl, alpine.form.travail_a_faire);
        syncSummernoteField(critereEl, alpine.form.critere_de_travail);
    }

    async function refreshDependentsByFiliere(filiereId, preserveValues = false) {
        const key = String(filiereId || '');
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

        // Groupes filtrés exclusivement parmi les groupes enseignés par le formateur
        const scopedGroupes = Array.isArray(groupesByFiliere[key]) ? groupesByFiliere[key] : [];
        applySelectOptions(groupeEl, scopedGroupes, desiredGroupe);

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
                applySelectOptions(sessionEl, list, desiredSession);
            }
        } catch (err) {
            console.warn('Chargement des sessions de la filière impossible:', err);
        }
    }

    const $ = window.jQuery;
    if ($ && $.fn) {
        if (sessionEl) {
            $(sessionEl).on('select2:select select2:clear', function() {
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
        }

        if (filiereEl) {
            $(filiereEl).on('select2:select select2:clear', function() {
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
    }

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastLoadedFiliere = undefined;
        const defaults = event.detail?.defaults || {};
        const hasDefaultGroupe = defaults.groupe_id !== undefined && defaults.groupe_id !== null && String(defaults.groupe_id) !== '';

        setTimeout(() => {
            syncImmutableFieldsForMode();
            const alpine = getAlpineComponent();

            if (alpine && alpine.form) {
                alpine.form.is_auto_insert_chapitres = Boolean(userPreferences.is_auto_insert_chapitres);
                alpine.form.is_auto_calcule_note_realisation = Boolean(userPreferences.is_auto_calcule_note_realisation);
            }

            if (!hasDefaultGroupe) {
                if (alpine && alpine.form) {
                    alpine.form.filiere_id = '';
                    alpine.form.groupe_id = '';
                    alpine.form.session_formation_id = '';
                }
                setSelectValue(filiereEl, '');
                applySelectOptions(groupeEl, initialGroupes, '');
                applySelectOptions(sessionEl, [], '');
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
            } else {
                applySelectOptions(sessionEl, [], '');
            }
        }, 40);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        setTimeout(() => {
            const alpine = getAlpineComponent();
            applySelectOptions(sessionEl, initialSessions, alpine?.form?.session_formation_id ?? '');
            applySelectOptions(groupeEl, initialGroupes, alpine?.form?.groupe_id ?? '');
            syncImmutableFieldsForMode();
        }, 40);
    });

    window.addEventListener('gapp:open-bulk-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        setTimeout(syncImmutableFieldsForMode, 30);
    });

    window.addEventListener('gapp:saved', (event) => {
        if (!matchesChannel(event.detail)) return;
        if (event.detail?.mode === 'create' && event.detail?.item) {
            userPreferences = {
                is_auto_insert_chapitres: Boolean(event.detail.item.is_auto_insert_chapitres),
                is_auto_calcule_note_realisation: Boolean(event.detail.item.is_auto_calcule_note_realisation),
            };
        }
    });
})();
</script>
@endsection
