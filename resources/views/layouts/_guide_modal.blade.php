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
            .solilms-guide-markdown h1 {
                font-size: 1.5rem;
                font-weight: 700;
                color: #0f172a;
                margin-bottom: 1rem;
                padding-bottom: 0.5rem;
                border-bottom: 2px solid #e2e8f0;
            }
            .solilms-guide-markdown h2 {
                font-size: 1.2rem;
                font-weight: 600;
                color: #0c5460;
                margin-top: 1.5rem;
                margin-bottom: 0.75rem;
                padding: 0.35rem 0.6rem;
                border-left: 4px solid #17a2b8;
                background-color: #f8fafc;
                border-radius: 0 0.25rem 0.25rem 0;
                transition: background-color 0.3s ease, box-shadow 0.3s ease;
            }
            .solilms-guide-markdown h3 {
                font-size: 1.05rem;
                font-weight: 600;
                color: #1e293b;
                margin-top: 1.15rem;
                margin-bottom: 0.5rem;
            }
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

                        <div class="d-flex align-items-center ml-auto">
                            <select id="gapp-guide-selector"
                                    class="form-control form-control-sm mr-2 d-none"
                                    style="width: auto; max-width: 240px;"
                                    aria-label="{{ __('Changer de guide') }}"></select>

                            <a id="gapp-guide-fullpage-link"
                               href="{{ route('core.guides.index') }}"
                               class="btn btn-outline-secondary btn-sm mr-2"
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
                                    {{ __('Sommaire') }}
                                </div>
                                <div id="gapp-guide-toc" class="list-group list-group-flush"></div>
                            </div>

                            <div id="gapp-guide-content-col" class="col-md-8 col-lg-9">
                                <div id="gapp-guide-content" class="solilms-guide-markdown"></div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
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
                let selectorBound = false;
                let modalDelegatesBound = false;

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

                function scrollToGuideAnchor(anchorId) {
                    const clean = cleanAnchor(anchorId);
                    const contentEl = document.getElementById('gapp-guide-content');
                    const tocEl = document.getElementById('gapp-guide-toc');
                    if (!contentEl) return;

                    contentEl.querySelectorAll('.solilms-guide-anchor-highlight').forEach((el) => {
                        el.classList.remove('solilms-guide-anchor-highlight');
                    });

                    if (tocEl) {
                        tocEl.querySelectorAll('.solilms-guide-toc-link').forEach((link) => {
                            link.classList.toggle('is-active', clean !== null && link.dataset.anchor === clean);
                        });
                    }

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

                    const resolvedAnchor = cleanAnchor(requestedAnchor) || cleanAnchor(data.activeAnchor);
                    pendingAnchor = resolvedAnchor;

                    if (fullPageEl) {
                        const params = new URLSearchParams();
                        if (data.slug) params.set('guide', data.slug);
                        if (resolvedAnchor) params.set('anchor', resolvedAnchor);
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
                            tocItems.forEach((item) => {
                                const link = document.createElement('a');
                                link.href = '#' + item.id;
                                link.dataset.anchor = item.id;
                                link.className = 'list-group-item list-group-item-action py-2 px-2 solilms-guide-toc-link';
                                if (item.level && item.level > 2) {
                                    link.style.paddingLeft = (0.75 + (item.level - 2) * 0.75) + 'rem';
                                }
                                link.textContent = item.title;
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

                    scrollToGuideAnchor(resolvedAnchor);
                }

                window.openSoliLmsGuide = async function (guideSlug = null, anchor = null) {
                    const modalEl = document.getElementById('gapp-guide-modal');
                    const loadingEl = document.getElementById('gapp-guide-loading');
                    const errorEl = document.getElementById('gapp-guide-error');
                    const layoutEl = document.getElementById('gapp-guide-layout');

                    if (!modalEl) return;

                    bindModalDelegates(modalEl);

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

                    const params = new URLSearchParams();
                    if (currentRouteName) {
                        params.set('route', currentRouteName);
                    }
                    if (cleanTargetAnchor) {
                        params.set('anchor', cleanTargetAnchor);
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
