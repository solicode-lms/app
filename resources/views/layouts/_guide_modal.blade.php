@auth
    @php
        $guideModalService = app(\Modules\Core\Services\GuideService::class);
        $guideModalUser = Auth::user();
        $guideModalAccessible = $guideModalUser instanceof \Modules\PkgAutorisation\Models\User
            ? $guideModalService->getAccessibleGuides($guideModalUser)
            : [];
    @endphp

    @if (!empty($guideModalAccessible))
        <style>
            #gapp-guide-modal {
                z-index: 1060;
            }
            #gapp-guide-modal .solilms-guide-toc-link {
                border: 0;
                border-left: 3px solid transparent;
                border-radius: 0;
                color: #334155;
                font-size: 0.875rem;
                transition: background-color 0.15s ease, border-color 0.15s ease;
            }
            #gapp-guide-modal .solilms-guide-toc-link:hover,
            #gapp-guide-modal .solilms-guide-toc-link.is-active {
                background-color: #f0f9ff;
                border-left-color: #17a2b8;
                color: #0c5460;
                font-weight: 600;
            }
            .solilms-guide-step {
                padding-bottom: 1rem;
                margin-bottom: 1.25rem;
                border-bottom: 1px dashed #e2e8f0;
            }
            .solilms-guide-step:last-child {
                border-bottom: 0;
                margin-bottom: 0;
                padding-bottom: 0;
            }
            .solilms-guide-step.is-active-step {
                border-left: 3px solid #17a2b8;
                padding-left: 0.85rem;
            }
            .solilms-guide-markdown h1 {
                font-size: 1.45rem;
                font-weight: 700;
                color: #0f172a;
                margin-bottom: 0.9rem;
                padding-bottom: 0.45rem;
                border-bottom: 2px solid #e2e8f0;
            }
            .solilms-guide-markdown h2 {
                font-size: 1.18rem;
                font-weight: 600;
                color: #0c5460;
                margin-top: 0.25rem;
                margin-bottom: 0.75rem;
                padding: 0.35rem 0.6rem;
                border-left: 4px solid #17a2b8;
                background-color: #f8fafc;
                border-radius: 0 0.25rem 0.25rem 0;
                transition: background-color 0.3s ease, box-shadow 0.3s ease;
            }
            .solilms-guide-markdown h3 {
                font-size: 1.03rem;
                font-weight: 600;
                color: #1e293b;
                margin-top: 1rem;
                margin-bottom: 0.5rem;
            }
            .solilms-guide-markdown h1.solilms-guide-anchor-highlight,
            .solilms-guide-markdown h2.solilms-guide-anchor-highlight,
            .solilms-guide-markdown h3.solilms-guide-anchor-highlight,
            .solilms-guide-markdown h4.solilms-guide-anchor-highlight {
                background-color: #fff3cd;
                border-left-color: #ffc107;
                box-shadow: 0 0 0 2px rgba(255, 193, 7, 0.35);
            }
            .solilms-guide-markdown ul,
            .solilms-guide-markdown ol {
                padding-left: 1.35rem;
                margin-bottom: 0.85rem;
            }
            .solilms-guide-markdown li {
                margin-bottom: 0.35rem;
                line-height: 1.55;
            }
            .solilms-guide-markdown p {
                line-height: 1.6;
                margin-bottom: 0.75rem;
            }
            .solilms-guide-markdown code {
                background-color: #f1f5f9;
                color: #b91c1c;
                padding: 0.1rem 0.35rem;
                border-radius: 0.25rem;
                font-size: 0.875em;
            }
            .solilms-guide-markdown pre {
                background-color: #0f172a;
                color: #e2e8f0;
                padding: 0.85rem 1rem;
                border-radius: 0.375rem;
                overflow-x: auto;
            }
            .solilms-guide-markdown pre code {
                background-color: transparent;
                color: inherit;
                padding: 0;
            }
            .solilms-guide-markdown blockquote {
                border-left: 4px solid #17a2b8;
                background-color: #f0f9ff;
                padding: 0.65rem 0.9rem;
                margin: 0.85rem 0;
                color: #0f172a;
                border-radius: 0 0.25rem 0.25rem 0;
            }
            .solilms-guide-markdown blockquote p:last-child {
                margin-bottom: 0;
            }
            .solilms-guide-markdown table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 1rem;
            }
            .solilms-guide-markdown th,
            .solilms-guide-markdown td {
                border: 1px solid #dee2e6;
                padding: 0.45rem 0.65rem;
                vertical-align: top;
            }
            .solilms-guide-markdown th {
                background-color: #f8f9fa;
                font-weight: 600;
            }
        </style>

        <div class="modal fade"
             id="gapp-guide-modal"
             tabindex="-1"
             role="dialog"
             aria-labelledby="gapp-guide-modal-title"
             aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
                <div class="modal-content">
                    <div class="modal-header align-items-center bg-light">
                        <h5 class="modal-title d-flex align-items-center mb-0" id="gapp-guide-modal-title">
                            <i class="far fa-question-circle text-info mr-2"></i>
                            <span id="gapp-guide-modal-title-text">{{ __('Guide Utilisateur') }}</span>
                        </h5>

                        <div class="d-flex align-items-center ml-auto flex-wrap" style="gap: 0.4rem;">
                            <button type="button"
                                    id="gapp-guide-mode-toggle"
                                    class="btn btn-outline-info btn-sm d-none"
                                    data-guide-mode="full"
                                    title="{{ __('Basculer entre étape courante et workflow complet') }}">
                                <i class="fas fa-crosshairs mr-1"></i>
                                <span id="gapp-guide-mode-toggle-label">{{ __('Étape courante') }}</span>
                            </button>

                            <select id="gapp-guide-selector"
                                    class="form-control form-control-sm d-none"
                                    style="width: auto; max-width: 220px;"
                                    aria-label="{{ __('Changer de guide') }}"></select>

                            <a id="gapp-guide-fullpage-link"
                               href="{{ route('core.guides.index') }}"
                               class="btn btn-outline-secondary btn-sm"
                               title="{{ __('Ouvrir en pleine page') }}">
                                <i class="fas fa-external-link-alt"></i>
                            </a>

                            <button type="button"
                                    class="close ml-1"
                                    data-dismiss="modal"
                                    aria-label="{{ __('Fermer') }}">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    </div>

                    <div class="modal-body" id="gapp-guide-modal-body">
                        <div id="gapp-guide-loading" class="text-center py-5 text-muted">
                            <i class="fas fa-spinner fa-spin fa-2x mb-2 text-info"></i>
                            <div>{{ __('Chargement du guide...') }}</div>
                        </div>

                        <div id="gapp-guide-error" class="alert alert-danger d-none mb-0" role="alert"></div>

                        <div id="gapp-guide-layout" class="row d-none">
                            <div id="gapp-guide-toc-col" class="col-md-4 col-lg-3 border-right mb-3 mb-md-0">
                                <div class="font-weight-bold text-uppercase text-muted small mb-2 px-2">
                                    {{ __('Workflow') }}
                                </div>
                                <div id="gapp-guide-toc" class="list-group list-group-flush"></div>
                            </div>

                            <div id="gapp-guide-content-col" class="col-md-8 col-lg-9">
                                <div id="gapp-guide-context-banner"
                                     class="alert alert-info py-2 px-3 mb-3 d-none align-items-center justify-content-between flex-wrap"
                                     style="gap: 0.5rem;">
                                    <div class="small mb-0">
                                        <i class="fas fa-map-marker-alt mr-1"></i>
                                        <strong>{{ __('Contexte :') }}</strong>
                                        <span id="gapp-guide-context-label"></span>
                                    </div>
                                    <span id="gapp-guide-step-counter" class="badge badge-light text-dark border d-none"></span>
                                </div>

                                <div id="gapp-guide-content" class="solilms-guide-markdown"></div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer py-2 d-flex align-items-center justify-content-between">
                        <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Navigation par étapes') }}">
                            <button type="button"
                                    id="gapp-guide-prev-step"
                                    class="btn btn-outline-secondary d-none"
                                    disabled>
                                <i class="fas fa-chevron-left mr-1"></i>
                                {{ __('Étape précédente') }}
                            </button>
                            <button type="button"
                                    id="gapp-guide-next-step"
                                    class="btn btn-outline-info d-none"
                                    disabled>
                                {{ __('Étape suivante') }}
                                <i class="fas fa-chevron-right ml-1"></i>
                            </button>
                        </div>

                        <button type="button" class="btn btn-secondary btn-sm ml-auto" data-dismiss="modal">
                            {{ __('Fermer') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            (function () {
                const guideShowBaseUrl = @json(route('core.guides.show'));
                const guideIndexBaseUrl = @json(route('core.guides.index'));
                const currentRouteName = @json(\Illuminate\Support\Facades\Route::currentRouteName());

                let pendingAnchor = null;
                let currentSteps = [];
                let currentStepIndex = 0;
                let currentMode = 'full'; // 'full' | 'single'
                let currentContextLabel = null;
                let selectorBound = false;
                let modalDelegatesBound = false;
                let controlsBound = false;

                function cleanAnchor(anchor) {
                    if (typeof anchor !== 'string') {
                        return null;
                    }
                    const trimmed = anchor.trim().replace(/^#+/, '');
                    return trimmed !== '' ? trimmed : null;
                }

                function showModalElement(modalEl) {
                    if (!modalEl) return;
                    if (window.jQuery && typeof window.jQuery.fn.modal === 'function') {
                        const $modal = window.jQuery(modalEl);
                        $modal.off('shown.bs.modal.solilmsGuide').on('shown.bs.modal.solilmsGuide', function () {
                            if (pendingAnchor) {
                                scrollToGuideAnchor(pendingAnchor);
                            }
                        });
                        $modal.modal('show');
                        return;
                    }

                    modalEl.classList.add('show');
                    modalEl.style.display = 'block';
                    modalEl.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('modal-open');
                }

                function hideModalElement(modalEl) {
                    if (!modalEl) return;
                    if (window.jQuery && typeof window.jQuery.fn.modal === 'function') {
                        window.jQuery(modalEl).modal('hide');
                        return;
                    }

                    modalEl.classList.remove('show');
                    modalEl.style.display = 'none';
                    modalEl.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('modal-open');
                }

                function findStepIndexByAnchorOrSlug(anchorId, stepSlug) {
                    if (!Array.isArray(currentSteps) || currentSteps.length === 0) {
                        return 0;
                    }

                    const clean = cleanAnchor(anchorId);
                    if (clean) {
                        const idx = currentSteps.findIndex((step) =>
                            step.anchor === clean || (Array.isArray(step.anchors) && step.anchors.includes(clean))
                        );
                        if (idx >= 0) return idx;
                    }

                    if (typeof stepSlug === 'string' && stepSlug !== '') {
                        const idx = currentSteps.findIndex((step) => step.slug === stepSlug);
                        if (idx >= 0) return idx;
                    }

                    return 0;
                }

                function updateStepStateUI() {
                    const contentEl = document.getElementById('gapp-guide-content');
                    const tocEl = document.getElementById('gapp-guide-toc');
                    const bannerEl = document.getElementById('gapp-guide-context-banner');
                    const contextLabelEl = document.getElementById('gapp-guide-context-label');
                    const counterEl = document.getElementById('gapp-guide-step-counter');
                    const modeBtn = document.getElementById('gapp-guide-mode-toggle');
                    const modeLabelEl = document.getElementById('gapp-guide-mode-toggle-label');
                    const prevBtn = document.getElementById('gapp-guide-prev-step');
                    const nextBtn = document.getElementById('gapp-guide-next-step');

                    const total = currentSteps.length;
                    const activeStep = total > 0 ? currentSteps[currentStepIndex] : null;

                    if (modeBtn && modeLabelEl) {
                        modeBtn.classList.toggle('d-none', total <= 1);
                        modeBtn.dataset.guideMode = currentMode;
                        modeLabelEl.textContent = currentMode === 'single'
                            ? @json(__('Workflow complet'))
                            : @json(__('Étape courante'));
                        modeBtn.classList.toggle('btn-info', currentMode === 'single');
                        modeBtn.classList.toggle('btn-outline-info', currentMode !== 'single');
                    }

                    if (prevBtn && nextBtn) {
                        prevBtn.classList.toggle('d-none', total <= 1);
                        nextBtn.classList.toggle('d-none', total <= 1);
                        prevBtn.disabled = currentStepIndex <= 0;
                        nextBtn.disabled = currentStepIndex >= total - 1;
                    }

                    if (bannerEl && contextLabelEl && counterEl) {
                        const effectiveLabel = currentContextLabel || (activeStep ? activeStep.title : null);
                        if (effectiveLabel || total > 0) {
                            contextLabelEl.textContent = effectiveLabel || '';
                            if (total > 0) {
                                counterEl.textContent = @json(__('Étape')) + ' ' + (currentStepIndex + 1) + ' / ' + total;
                                counterEl.classList.remove('d-none');
                            } else {
                                counterEl.classList.add('d-none');
                            }
                            bannerEl.classList.remove('d-none');
                            bannerEl.classList.add('d-flex');
                        } else {
                            bannerEl.classList.add('d-none');
                            bannerEl.classList.remove('d-flex');
                        }
                    }

                    if (contentEl) {
                        const sections = contentEl.querySelectorAll('.solilms-guide-step');
                        sections.forEach((sec) => {
                            const order = Number(sec.dataset.stepOrder || '0');
                            const isCurrent = activeStep && order === activeStep.order;
                            sec.classList.toggle('is-active-step', Boolean(isCurrent));
                            if (currentMode === 'single' && total > 1) {
                                sec.classList.toggle('d-none', !isCurrent);
                            } else {
                                sec.classList.remove('d-none');
                            }
                        });
                    }

                    if (tocEl && activeStep) {
                        tocEl.querySelectorAll('.solilms-guide-toc-link').forEach((link) => {
                            const linkAnchor = link.dataset.anchor || '';
                            const linkOrder = Number(link.dataset.stepOrder || '0');
                            const isActive = (pendingAnchor && linkAnchor === pendingAnchor)
                                || (!pendingAnchor && linkOrder === activeStep.order);
                            link.classList.toggle('is-active', isActive);
                        });
                    }
                }

                function scrollToGuideAnchor(anchorId) {
                    const clean = cleanAnchor(anchorId);
                    const contentEl = document.getElementById('gapp-guide-content');
                    if (!contentEl) return;

                    contentEl.querySelectorAll('.solilms-guide-anchor-highlight').forEach((el) => {
                        el.classList.remove('solilms-guide-anchor-highlight');
                    });

                    if (clean) {
                        currentStepIndex = findStepIndexByAnchorOrSlug(clean, null);
                    }
                    updateStepStateUI();

                    if (!clean) {
                        const modalBody = document.getElementById('gapp-guide-modal-body');
                        if (modalBody) modalBody.scrollTop = 0;
                        return;
                    }

                    const target = contentEl.querySelector('#' + CSS.escape(clean));
                    if (target) {
                        target.classList.add('solilms-guide-anchor-highlight');
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }

                function goToStepIndex(newIndex) {
                    if (!Array.isArray(currentSteps) || currentSteps.length === 0) return;
                    const clamped = Math.max(0, Math.min(currentSteps.length - 1, newIndex));
                    currentStepIndex = clamped;
                    const targetStep = currentSteps[clamped];
                    pendingAnchor = targetStep.anchor || null;
                    if (currentContextLabel && targetStep.title) {
                        currentContextLabel = targetStep.title;
                    }
                    scrollToGuideAnchor(pendingAnchor);
                }

                function bindControlsOnce() {
                    if (controlsBound) return;
                    controlsBound = true;

                    const modeBtn = document.getElementById('gapp-guide-mode-toggle');
                    const prevBtn = document.getElementById('gapp-guide-prev-step');
                    const nextBtn = document.getElementById('gapp-guide-next-step');

                    if (modeBtn) {
                        modeBtn.addEventListener('click', function () {
                            currentMode = currentMode === 'single' ? 'full' : 'single';
                            updateStepStateUI();
                            if (pendingAnchor) {
                                scrollToGuideAnchor(pendingAnchor);
                            }
                        });
                    }

                    if (prevBtn) {
                        prevBtn.addEventListener('click', function () {
                            goToStepIndex(currentStepIndex - 1);
                        });
                    }

                    if (nextBtn) {
                        nextBtn.addEventListener('click', function () {
                            goToStepIndex(currentStepIndex + 1);
                        });
                    }
                }

                function bindModalDelegates(modalEl) {
                    if (modalDelegatesBound || !modalEl) return;
                    modalDelegatesBound = true;

                    modalEl.addEventListener('click', function (event) {
                        const dismissBtn = event.target.closest('[data-dismiss="modal"]');
                        if (dismissBtn && !(window.jQuery && typeof window.jQuery.fn.modal === 'function')) {
                            event.preventDefault();
                            hideModalElement(modalEl);
                            return;
                        }

                        const anchorLink = event.target.closest('a[href^="#"]');
                        if (anchorLink && (anchorLink.closest('#gapp-guide-toc') || anchorLink.closest('#gapp-guide-content'))) {
                            event.preventDefault();
                            const targetId = cleanAnchor(anchorLink.getAttribute('href'));
                            pendingAnchor = targetId;
                            if (anchorLink.dataset.stepOrder) {
                                const orderIdx = currentSteps.findIndex((s) => s.order === Number(anchorLink.dataset.stepOrder));
                                if (orderIdx >= 0) {
                                    currentStepIndex = orderIdx;
                                    currentContextLabel = currentSteps[orderIdx].title || currentContextLabel;
                                }
                            }
                            scrollToGuideAnchor(targetId);
                        }
                    });
                }

                function renderGuidePayload(data, requestedAnchor) {
                    const titleEl = document.getElementById('gapp-guide-modal-title-text');
                    const selectorEl = document.getElementById('gapp-guide-selector');
                    const fullPageEl = document.getElementById('gapp-guide-fullpage-link');
                    const tocCol = document.getElementById('gapp-guide-toc-col');
                    const tocEl = document.getElementById('gapp-guide-toc');
                    const contentCol = document.getElementById('gapp-guide-content-col');
                    const contentEl = document.getElementById('gapp-guide-content');
                    const layoutEl = document.getElementById('gapp-guide-layout');

                    if (titleEl) {
                        titleEl.textContent = data.title || 'Guide Utilisateur';
                    }

                    currentSteps = Array.isArray(data.steps) ? data.steps : [];
                    currentMode = 'full';
                    currentContextLabel = data.contextLabel || null;

                    const resolvedAnchor = cleanAnchor(requestedAnchor) || cleanAnchor(data.activeAnchor);
                    pendingAnchor = resolvedAnchor;
                    currentStepIndex = findStepIndexByAnchorOrSlug(resolvedAnchor, data.activeStepSlug);

                    if (!pendingAnchor && currentSteps[currentStepIndex]) {
                        pendingAnchor = currentSteps[currentStepIndex].anchor || null;
                    }

                    if (fullPageEl) {
                        const params = new URLSearchParams();
                        if (data.slug) params.set('guide', data.slug);
                        if (pendingAnchor) params.set('anchor', pendingAnchor);
                        fullPageEl.href = guideIndexBaseUrl + (params.toString() ? '?' + params.toString() : '');
                    }

                    if (selectorEl) {
                        const guides = Array.isArray(data.accessibleGuides) ? data.accessibleGuides : [];
                        selectorEl.innerHTML = '';
                        if (guides.length > 1) {
                            guides.forEach((guide) => {
                                const option = document.createElement('option');
                                option.value = guide.slug;
                                option.textContent = guide.title;
                                option.selected = guide.slug === data.slug;
                                selectorEl.appendChild(option);
                            });
                            selectorEl.classList.remove('d-none');

                            if (!selectorBound) {
                                selectorBound = true;
                                selectorEl.addEventListener('change', function () {
                                    window.openSoliLmsGuide(this.value, null);
                                });
                            }
                        } else {
                            selectorEl.classList.add('d-none');
                        }
                    }

                    const tocItems = Array.isArray(data.toc) ? data.toc : [];
                    if (tocEl && tocCol && contentCol) {
                        tocEl.innerHTML = '';
                        if (tocItems.length > 0) {
                            const seenSteps = new Set();
                            tocItems.forEach((item) => {
                                const link = document.createElement('a');
                                link.href = '#' + item.id;
                                link.dataset.anchor = item.id;
                                if (item.stepOrder) {
                                    link.dataset.stepOrder = String(item.stepOrder);
                                }
                                link.className = 'list-group-item list-group-item-action py-2 px-2 d-flex align-items-start solilms-guide-toc-link';

                                if (item.stepOrder && !seenSteps.has(item.stepOrder)) {
                                    seenSteps.add(item.stepOrder);
                                    const badge = document.createElement('span');
                                    badge.className = 'badge badge-light border text-info mr-2 mt-1';
                                    badge.textContent = String(item.stepOrder);
                                    link.appendChild(badge);
                                } else if (item.level && item.level > 2) {
                                    link.style.paddingLeft = (1.5 + (item.level - 2) * 0.65) + 'rem';
                                }

                                const textSpan = document.createElement('span');
                                textSpan.textContent = item.title;
                                link.appendChild(textSpan);
                                tocEl.appendChild(link);
                            });
                            tocCol.classList.remove('d-none');
                            contentCol.className = 'col-md-8 col-lg-9';
                        } else {
                            tocCol.classList.add('d-none');
                            contentCol.className = 'col-12';
                        }
                    }

                    if (contentEl) {
                        contentEl.innerHTML = data.html || '';
                    }

                    if (layoutEl) {
                        layoutEl.classList.remove('d-none');
                    }

                    scrollToGuideAnchor(pendingAnchor);
                }

                window.openSoliLmsGuide = async function (guideSlug = null, anchor = null, extraContext = null) {
                    const modalEl = document.getElementById('gapp-guide-modal');
                    const loadingEl = document.getElementById('gapp-guide-loading');
                    const errorEl = document.getElementById('gapp-guide-error');
                    const layoutEl = document.getElementById('gapp-guide-layout');

                    if (!modalEl) return;

                    bindModalDelegates(modalEl);
                    bindControlsOnce();

                    const cleanSlug = typeof guideSlug === 'string' && guideSlug.trim() !== ''
                        ? guideSlug.trim()
                        : null;
                    const cleanTargetAnchor = cleanAnchor(anchor);
                    pendingAnchor = cleanTargetAnchor;

                    if (loadingEl) loadingEl.classList.remove('d-none');
                    if (errorEl) {
                        errorEl.classList.add('d-none');
                        errorEl.textContent = '';
                    }
                    if (layoutEl) layoutEl.classList.add('d-none');

                    showModalElement(modalEl);

                    let url = guideShowBaseUrl;
                    if (cleanSlug) {
                        url += '/' + encodeURIComponent(cleanSlug);
                    }

                    const pageQuery = new URLSearchParams(window.location.search);
                    const liveContext = {
                        viewType: pageQuery.get('viewType'),
                        apprenant_id: pageQuery.get('apprenant_id'),
                        path: window.location.pathname.replace(/^\/+/, ''),
                    };

                    if (extraContext && typeof extraContext === 'object') {
                        Object.keys(extraContext).forEach((key) => {
                            if (extraContext[key] !== undefined && extraContext[key] !== null) {
                                liveContext[key] = extraContext[key];
                            }
                        });
                    }

                    const params = new URLSearchParams();
                    if (currentRouteName) {
                        params.set('route', currentRouteName);
                    }
                    if (cleanTargetAnchor) {
                        params.set('anchor', cleanTargetAnchor);
                    }
                    if (liveContext.viewType) {
                        params.set('viewType', String(liveContext.viewType));
                    }
                    if (liveContext.apprenant_id) {
                        params.set('apprenant_id', String(liveContext.apprenant_id));
                    }
                    if (liveContext.path) {
                        params.set('path', String(liveContext.path));
                    }
                    if (params.toString()) {
                        url += '?' + params.toString();
                    }

                    try {
                        const response = await fetch(url, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                        });

                        if (!response.ok) {
                            let message = 'Impossible de charger le guide utilisateur.';
                            if (response.status === 403) {
                                message = 'Vous n\'avez pas accès à ce guide utilisateur.';
                            } else if (response.status === 404) {
                                message = 'Le guide utilisateur demandé est introuvable.';
                            }
                            throw new Error(message);
                        }

                        const payload = await response.json();
                        if (loadingEl) loadingEl.classList.add('d-none');
                        renderGuidePayload(payload, cleanTargetAnchor);
                    } catch (err) {
                        if (loadingEl) loadingEl.classList.add('d-none');
                        if (errorEl) {
                            errorEl.textContent = err instanceof Error ? err.message : 'Erreur lors du chargement du guide.';
                            errorEl.classList.remove('d-none');
                        }
                    }
                };
            })();
        </script>
    @endif
@endauth
