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
    const groupesByProjetUrl = @json(route('affectationProjets.groupesByProjet'));
    const seuilMoyenVal = @json((string) $seuilMoyen);

    window.__gappAffectationInit = window.__gappAffectationInit || {};
    if (window.__gappAffectationInit[modalId]) {
        return;
    }
    window.__gappAffectationInit[modalId] = true;

    const getModalEl = () => document.getElementById(modalId);
    const getFormEl = () => document.getElementById(`${prefix}-form`);
    const getProjetEl = () => document.getElementById(`${prefix}_projet_id`);
    const getGroupeEl = () => document.getElementById(`${prefix}_groupe_id`);
    const getAnneeEl = () => document.getElementById(`${prefix}_annee_formation_id`);
    const getSeuilBlocageEl = () => document.getElementById(`${prefix}_seuil_blocage_minutes`);
    const getSeuilLiveEl = () => document.getElementById(`${prefix}_seuil_live_coding`);

    const STORAGE_BLOCAGE_KEY = 'affectation_projet_seuil_blocage_minutes';
    const STORAGE_LIVE_KEY = 'affectation_projet_seuil_live_coding';
    let lastContextKey = undefined;
    let pendingContextReq = 0;

    function matchesChannel(detail) {
        if (!detail) return true;
        return detail.channel ? detail.channel === channelName : detail.entity === 'affectationProjet';
    }

    function getAlpineComponent() {
        const modalEl = getModalEl();
        if (!modalEl) return null;
        const xRoot = modalEl.querySelector('[x-data*="entityFormModal"]') || modalEl.querySelector('[x-data]');
        if (!xRoot) return null;
        if (window.Alpine && typeof window.Alpine.$data === 'function') {
            return window.Alpine.$data(xRoot);
        }
        return xRoot._x_dataStack ? xRoot._x_dataStack[0] : null;
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function ensureContextBanner() {
        const formEl = getFormEl();
        if (!formEl) return null;

        let banner = formEl.querySelector('[data-gapp-affectation-context-banner="1"]');
        if (banner) return banner;

        banner = document.createElement('div');
        banner.dataset.gappAffectationContextBanner = '1';
        banner.className = 'hidden rounded-xl border px-4 py-3';
        banner.style.borderColor = 'var(--aui-border)';
        banner.style.backgroundColor = 'var(--aui-surface-subtle)';

        const gridEl = formEl.querySelector('.grid');
        if (gridEl) {
            formEl.insertBefore(banner, gridEl);
        } else {
            formEl.prepend(banner);
        }

        return banner;
    }

    function setInheritedFieldsHidden(hidden) {
        [getProjetEl(), getGroupeEl(), getAnneeEl()].forEach((el) => {
            const col = el?.closest('[class*="md:col-span-"]');
            if (col) {
                col.classList.toggle('hidden', hidden);
                if (hidden) {
                    col.setAttribute('hidden', 'hidden');
                } else {
                    col.removeAttribute('hidden');
                }
            }
        });
    }

    function renderContextBanner({ projetLabel, groupeLabel, anneeLabel, loading = false } = {}) {
        const banner = ensureContextBanner();
        if (!banner) return;

        const hasInfo = Boolean(projetLabel || groupeLabel || anneeLabel || loading);
        if (!hasInfo) {
            banner.classList.add('hidden');
            banner.innerHTML = '';
            return;
        }

        const pText = projetLabel || (loading ? 'Chargement...' : '—');
        const gText = groupeLabel || (loading ? 'Chargement...' : '—');
        const aText = anneeLabel || '';

        banner.classList.remove('hidden');
        banner.innerHTML = `
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg" style="background-color: var(--aui-brand-soft); color: var(--aui-brand);">
                        <i class="fas fa-rocket text-xs"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="text-[11px] font-medium" style="color: var(--aui-text-muted);">Projet</div>
                        <div class="truncate text-sm font-semibold" style="color: var(--aui-text);">${escapeHtml(pText)}</div>
                    </div>
                </div>
                <div class="flex min-w-0 items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg" style="background-color: var(--aui-brand-soft); color: var(--aui-brand);">
                        <i class="fas fa-users text-xs"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="text-[11px] font-medium" style="color: var(--aui-text-muted);">Groupe</div>
                        <div class="truncate text-sm font-semibold" style="color: var(--aui-text);">${escapeHtml(gText)}</div>
                    </div>
                </div>
                ${aText ? `
                <div class="flex min-w-0 items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg" style="background-color: var(--aui-surface-hover); color: var(--aui-text-secondary);">
                        <i class="fas fa-calendar-alt text-xs"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="text-[11px] font-medium" style="color: var(--aui-text-muted);">Année de formation</div>
                        <div class="truncate text-sm font-medium" style="color: var(--aui-text-secondary);">${escapeHtml(aText)}</div>
                    </div>
                </div>` : ''}
            </div>
        `;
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

    function applyStoredDefaultsOnCreate(serverDefaults = {}) {
        const alpine = getAlpineComponent();
        if (!alpine || alpine.mode !== 'create' || !alpine.form) return;

        if (!alpine.form.date_debut && serverDefaults.date_debut) {
            alpine.form.date_debut = serverDefaults.date_debut;
        }
        if (!alpine.form.date_fin && serverDefaults.date_fin) {
            alpine.form.date_fin = serverDefaults.date_fin;
        }
        if (!alpine.form.description && serverDefaults.description) {
            alpine.form.description = serverDefaults.description;
        }
        if ((alpine.form.echelle_note_cible === '' || alpine.form.echelle_note_cible === null || alpine.form.echelle_note_cible === undefined) && serverDefaults.echelle_note_cible !== undefined) {
            alpine.form.echelle_note_cible = serverDefaults.echelle_note_cible;
        }

        const storedBlocage = localStorage.getItem(STORAGE_BLOCAGE_KEY);
        const targetBlocage = (storedBlocage !== null && storedBlocage.trim() !== '')
            ? storedBlocage
            : (serverDefaults.seuil_blocage_minutes ?? seuilMoyenVal);
        if (targetBlocage !== '' && targetBlocage !== null && targetBlocage !== undefined) {
            alpine.form.seuil_blocage_minutes = targetBlocage;
            const seuilBlocageEl = getSeuilBlocageEl();
            if (seuilBlocageEl) seuilBlocageEl.value = String(targetBlocage);
        }

        const storedLive = localStorage.getItem(STORAGE_LIVE_KEY);
        const targetLive = (storedLive !== null && storedLive.trim() !== '')
            ? storedLive
            : (serverDefaults.seuil_live_coding ?? 50);
        if (targetLive !== '' && targetLive !== null && targetLive !== undefined) {
            alpine.form.seuil_live_coding = targetLive;
            const seuilLiveEl = getSeuilLiveEl();
            if (seuilLiveEl) seuilLiveEl.value = String(targetLive);
        }

        if (typeof alpine.syncFormAdapters === 'function') {
            alpine.syncFormAdapters();
        }
    }

    async function loadContextForProjet(projetId, affectationId, mode = 'create', fallbackLabels = {}) {
        const key = String(mode) + ':' + String(projetId || '') + ':' + String(affectationId || '');
        if (lastContextKey === key) return;
        lastContextKey = key;

        if (!projetId && !affectationId) {
            setInheritedFieldsHidden(false);
            renderContextBanner({});
            return;
        }

        setInheritedFieldsHidden(true);
        renderContextBanner({
            projetLabel: fallbackLabels.projetLabel || '',
            groupeLabel: fallbackLabels.groupeLabel || '',
            anneeLabel: fallbackLabels.anneeLabel || '',
            loading: true,
        });

        const reqId = ++pendingContextReq;
        const params = new URLSearchParams();
        if (projetId) params.set('projet_id', String(projetId));
        if (affectationId) params.set('affectation_id', String(affectationId));

        try {
            const res = await fetch(groupesByProjetUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok || reqId !== pendingContextReq) return;
            const data = await res.json();
            const ctx = data.context || null;
            const alpine = getAlpineComponent();

            if (ctx) {
                if (alpine && alpine.form) {
                    if (ctx.projet_id) alpine.form.projet_id = ctx.projet_id;
                    if (mode === 'create' || !alpine.form.groupe_id) {
                        if (ctx.groupe_id) alpine.form.groupe_id = ctx.groupe_id;
                    }
                    if (mode === 'create' || !alpine.form.annee_formation_id) {
                        if (ctx.annee_formation_id) alpine.form.annee_formation_id = ctx.annee_formation_id;
                    }
                }

                renderContextBanner({
                    projetLabel: ctx.projet_label || fallbackLabels.projetLabel || '',
                    groupeLabel: ctx.groupe_label || fallbackLabels.groupeLabel || '',
                    anneeLabel: ctx.annee_formation_label || fallbackLabels.anneeLabel || '',
                });

                if (mode === 'create') {
                    applyStoredDefaultsOnCreate(ctx.defaults || {});
                }
            } else {
                renderContextBanner({
                    projetLabel: fallbackLabels.projetLabel || '',
                    groupeLabel: fallbackLabels.groupeLabel || '',
                    anneeLabel: fallbackLabels.anneeLabel || '',
                });
            }
        } catch (err) {
            console.warn('Chargement contexte affectation impossible:', err);
        }
    }

    function enhanceAll() {
        enhanceSeuilBlocage();
        enhanceSeuilLiveCoding();
        ensureContextBanner();
    }

    document.addEventListener('input', (event) => {
        if (event.target?.id === `${prefix}_seuil_blocage_minutes` && event.target.value) {
            localStorage.setItem(STORAGE_BLOCAGE_KEY, event.target.value);
        }
        if (event.target?.id === `${prefix}_seuil_live_coding` && event.target.value) {
            localStorage.setItem(STORAGE_LIVE_KEY, event.target.value);
        }
    });

    window.addEventListener('gapp:open-create', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastContextKey = undefined;
        const detailDefaults = event?.detail?.defaults || {};
        const detailLabels = event?.detail?.defaultLabels || {};
        setTimeout(() => {
            enhanceAll();
            const alpine = getAlpineComponent();
            const pid = detailDefaults.projet_id || alpine?.form?.projet_id || getProjetEl()?.value || '';
            if (pid) {
                loadContextForProjet(pid, '', 'create', {
                    projetLabel: detailLabels.projet_id || '',
                });
            } else {
                setInheritedFieldsHidden(false);
                renderContextBanner({});
                applyStoredDefaultsOnCreate({});
            }
        }, 40);
    });

    window.addEventListener('gapp:open-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastContextKey = undefined;
        const detailItem = event?.detail?.item || {};
        setTimeout(() => {
            enhanceAll();
            const alpine = getAlpineComponent();
            const pid = detailItem.projet_id ?? alpine?.form?.projet_id ?? getProjetEl()?.value ?? '';
            const affectationId = (alpine && alpine.mode === 'edit' ? alpine.entityId : null) ?? detailItem.id ?? '';
            loadContextForProjet(pid, affectationId, 'edit', {
                projetLabel: detailItem.projet_titre || '',
                groupeLabel: detailItem.groupe_code || '',
                anneeLabel: detailItem.anneeFormation_nom || '',
            });
        }, 40);
    });

    window.addEventListener('gapp:open-bulk-edit', (event) => {
        if (!matchesChannel(event.detail)) return;
        lastContextKey = undefined;
        setTimeout(() => {
            enhanceAll();
            setInheritedFieldsHidden(false);
            renderContextBanner({});
        }, 40);
    });
})();
</script>
@endsection
