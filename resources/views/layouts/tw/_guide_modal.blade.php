@auth
    @php
        $guideModalService = app(\Modules\Core\Services\GuideService::class);
        $guideModalUser = Auth::user();
        $guideModalAccessible = $guideModalUser instanceof \Modules\PkgAutorisation\Models\User
            ? $guideModalService->getAccessibleGuides($guideModalUser)
            : [];
    @endphp

    @if (!empty($guideModalAccessible))
        @include('layouts._guide_styles')

        <script>
            (function () {
                if (typeof window.openSoliLmsGuide !== 'function') {
                    window.__pendingSoliLmsGuideCall = null;
                    window.openSoliLmsGuide = function (slug = null, anchor = null, extraContext = null) {
                        window.__pendingSoliLmsGuideCall = [slug, anchor, extraContext];
                    };
                }
            })();
        </script>

        <div x-data="{
                loading: false,
                error: '',
                title: @js(__('Guide Utilisateur')),
                steps: [],
                guides: [],
                selectedSlug: '',
                currentStepIndex: 0,
                contextualStepIndex: null,
                mode: 'single',
                contextLabel: null,
                activeAnchor: null,
                lastExtraContext: null,
                routeName: @js(request()->route()?->getName() ?? ''),
                guideIndexUrl: @js(route('core.guides.index')),
                guideShowUrl: @js(route('core.guides.show')),

                init() {
                    window.openSoliLmsGuide = (slug = null, anchor = null, extraContext = null) => this.loadGuide(slug, anchor, extraContext);
                    if (Array.isArray(window.__pendingSoliLmsGuideCall)) {
                        const pending = window.__pendingSoliLmsGuideCall;
                        window.__pendingSoliLmsGuideCall = null;
                        this.loadGuide(pending[0], pending[1], pending[2]);
                    }
                },

                get activeStep() {
                    return this.steps[this.currentStepIndex] || null;
                },

                get stepCounterLabel() {
                    if (!this.steps.length) return '';
                    return @js(__('Étape')) + ' ' + (this.currentStepIndex + 1) + ' / ' + this.steps.length;
                },

                get currentFullpageUrl() {
                    const params = new URLSearchParams();
                    if (this.selectedSlug) {
                        params.set('guide', this.selectedSlug);
                    }
                    const targetAnchor = this.activeStep?.anchor || this.activeAnchor;
                    if (targetAnchor) {
                        params.set('anchor', targetAnchor);
                    }
                    if (this.routeName) {
                        params.set('route', this.routeName);
                    }
                    const pageQuery = new URLSearchParams(window.location.search);
                    const viewType = this.lastExtraContext?.viewType || pageQuery.get('viewType');
                    const apprenantId = this.lastExtraContext?.apprenant_id || pageQuery.get('apprenant_id');
                    if (viewType) params.set('viewType', String(viewType));
                    if (apprenantId) params.set('apprenant_id', String(apprenantId));

                    const qs = params.toString();
                    return this.guideIndexUrl + (qs ? '?' + qs : '');
                },

                shortStepTitle(rawTitle) {
                    return String(rawTitle || '').replace(/^Étape\s+\d+\s*[—-]\s*/i, '');
                },

                cleanAnchor(val) {
                    if (typeof val !== 'string') return null;
                    const trimmed = val.trim().replace(/^#+/, '');
                    return trimmed !== '' ? trimmed : null;
                },

                findStepIndex(anchor, stepSlug) {
                    if (!this.steps.length) return 0;
                    const clean = this.cleanAnchor(anchor);
                    if (clean) {
                        const byAnchor = this.steps.findIndex((s) =>
                            s.anchor === clean || (Array.isArray(s.anchors) && s.anchors.includes(clean))
                        );
                        if (byAnchor >= 0) return byAnchor;
                    }
                    if (typeof stepSlug === 'string' && stepSlug !== '') {
                        const bySlug = this.steps.findIndex((s) => s.slug === stepSlug);
                        if (bySlug >= 0) return bySlug;
                    }
                    return 0;
                },

                enhanceSteps() {
                    this.$nextTick(() => {
                        const contentEl = document.getElementById('aui-guide-content');
                        if (contentEl && typeof window.enhanceSoliLmsGuideCards === 'function') {
                            const metaMap = {};
                            this.steps.forEach((step) => {
                                if (step.slug) {
                                    metaMap[step.slug] = {
                                        imageUrl: step.imageUrl || null,
                                        imageAlt: step.imageAlt || step.title || '',
                                    };
                                }
                            });
                            window.enhanceSoliLmsGuideCards(contentEl, metaMap);
                        }
                    });
                },

                selectStep(index) {
                    if (!this.steps.length) return;
                    const clamped = Math.max(0, Math.min(this.steps.length - 1, Number(index)));
                    this.currentStepIndex = clamped;
                    const target = this.steps[clamped];
                    this.activeAnchor = target?.anchor || null;
                    if (this.mode === 'full') {
                        this.$nextTick(() => {
                            const contentEl = document.getElementById('aui-guide-content');
                            const sectionEl = target?.slug
                                ? contentEl?.querySelector('[data-step-slug=\x22' + CSS.escape(target.slug) + '\x22]')
                                : null;
                            sectionEl?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        });
                    }
                },

                toggleMode() {
                    this.mode = this.mode === 'single' ? 'full' : 'single';
                    if (this.mode === 'full') {
                        this.selectStep(this.currentStepIndex);
                    }
                },

                async loadGuide(slug = null, anchor = null, extraContext = null) {
                    this.loading = true;
                    this.error = '';
                    this.lastExtraContext = extraContext && typeof extraContext === 'object' ? extraContext : null;

                    $store.activeUi.openModal('aui-guide-modal', {
                        title: this.title,
                    });

                    let url = this.guideShowUrl;
                    if (slug && String(slug).trim() !== '') {
                        url += '/' + encodeURIComponent(String(slug).trim());
                    }

                    const pageQuery = new URLSearchParams(window.location.search);
                    const params = new URLSearchParams();
                    if (this.routeName) params.set('route', this.routeName);
                    const cleanTargetAnchor = this.cleanAnchor(anchor);
                    if (cleanTargetAnchor) params.set('anchor', cleanTargetAnchor);

                    const viewType = this.lastExtraContext?.viewType || pageQuery.get('viewType');
                    const apprenantId = this.lastExtraContext?.apprenant_id || pageQuery.get('apprenant_id');
                    if (viewType) params.set('viewType', String(viewType));
                    if (apprenantId) params.set('apprenant_id', String(apprenantId));
                    params.set('path', window.location.pathname.replace(/^\/+/, ''));

                    if (params.toString()) url += '?' + params.toString();

                    try {
                        const response = await fetch(url, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        });
                        if (!response.ok) {
                            throw new Error(response.status === 403
                                ? @js(__("Vous n'avez pas accès à ce guide utilisateur."))
                                : @js(__('Impossible de charger le guide utilisateur.')));
                        }
                        const data = await response.json();
                        this.title = data.title || @js(__('Guide Utilisateur'));
                        this.steps = Array.isArray(data.steps) ? data.steps : [];
                        this.guides = Array.isArray(data.accessibleGuides) ? data.accessibleGuides : [];
                        this.selectedSlug = data.slug || '';
                        this.mode = 'single';
                        this.contextLabel = data.contextLabel || null;

                        const resolvedAnchor = cleanTargetAnchor || this.cleanAnchor(data.activeAnchor);
                        this.currentStepIndex = this.findStepIndex(resolvedAnchor, data.activeStepSlug);
                        this.contextualStepIndex = this.currentStepIndex;
                        this.activeAnchor = resolvedAnchor || this.steps[this.currentStepIndex]?.anchor || null;

                        $store.activeUi.setModalMeta('aui-guide-modal', {
                            title: this.title,
                            subtitle: this.contextLabel || '',
                        });

                        this.enhanceSteps();
                    } catch (err) {
                        this.error = err instanceof Error ? err.message : @js(__('Erreur de chargement.'));
                    } finally {
                        this.loading = false;
                    }
                }
            }">

            <x-ui.modal name="aui-guide-modal" title="{{ __('Guide Utilisateur') }}" size="2xl" :flush="true">
                {{-- Barre d'outils contextuelle --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-b px-5 py-2.5"
                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="flex flex-wrap items-center gap-2">
                        <span x-show="steps.length > 0"
                              x-cloak
                              id="aui-guide-step-counter"
                              class="aui-badge aui-badge-brand aui-tabular"
                              x-text="stepCounterLabel"></span>

                        <span x-show="contextualStepIndex !== null && currentStepIndex === contextualStepIndex"
                              x-cloak
                              class="aui-badge aui-badge-info">
                            <i class="fas fa-map-marker-alt text-[10px]"></i>
                            <span>{{ __('Écran actuel') }}</span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                x-show="steps.length > 1"
                                x-cloak
                                id="aui-guide-mode-toggle"
                                :data-guide-mode="mode"
                                @click="toggleMode()"
                                class="aui-btn aui-btn-sm"
                                :class="mode === 'full' ? 'aui-btn-primary' : 'aui-btn-secondary'">
                            <i class="fas fa-stream"></i>
                            <span x-text="mode === 'single' ? @js(__('Workflow complet')) : @js(__('Étape courante'))"></span>
                        </button>

                        <select id="aui-guide-selector"
                                x-show="guides.length > 1"
                                x-cloak
                                class="aui-select aui-select-sm w-52"
                                aria-label="{{ __('Changer de guide') }}"
                                x-model="selectedSlug"
                                @change="loadGuide(selectedSlug)">
                            <template x-for="g in guides" :key="g.slug">
                                <option :value="g.slug" x-text="g.title"></option>
                            </template>
                        </select>

                        <a id="aui-guide-fullpage-link"
                           :href="currentFullpageUrl"
                           class="aui-btn aui-btn-secondary aui-btn-sm"
                           title="{{ __('Ouvrir en pleine page') }}">
                            <i class="fas fa-external-link-alt"></i>
                            <span>{{ __('Pleine page') }}</span>
                        </a>
                    </div>
                </div>

                {{-- Chargement / Erreur --}}
                <div x-show="loading" class="flex items-center justify-center gap-2 py-12 text-xs" style="color: var(--aui-text-muted);">
                    <span class="aui-spinner"></span>
                    <span>{{ __('Chargement du guide...') }}</span>
                </div>

                <div x-show="error" x-cloak class="p-5">
                    <x-ui.alert tone="danger">
                        <span x-text="error"></span>
                    </x-ui.alert>
                </div>

                {{-- Espace 2 colonnes : Sommaire Workflow + Interface dédiée par étape --}}
                <div x-show="!loading && !error"
                     x-cloak
                     id="aui-guide-layout"
                     class="solilms-guide-workspace min-h-0 flex-1"
                     :class="mode === 'single' ? 'is-single-mode' : 'is-full-mode'">
                    <aside x-show="steps.length > 0"
                           class="solilms-guide-sidebar"
                           aria-label="{{ __('Workflow') }}">
                        <div class="mb-2 px-2 text-[11px] font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                            {{ __('Workflow') }}
                        </div>
                        <nav class="space-y-1" id="aui-guide-toc">
                            <template x-for="(step, idx) in steps" :key="'toc-' + selectedSlug + '-' + step.slug">
                                <a :href="'#' + step.anchor"
                                   @click.prevent="selectStep(idx)"
                                   class="solilms-guide-toc-link flex items-center gap-2 px-2 py-2"
                                   :class="{ 'is-active': idx === currentStepIndex }">
                                    <span class="solilms-guide-step-num" x-text="step.order"></span>
                                    <span class="truncate" x-text="shortStepTitle(step.title)"></span>
                                </a>
                            </template>
                        </nav>
                    </aside>

                    <div id="aui-guide-content-col" class="solilms-guide-content-pane flex-1 overflow-y-auto">
                        <div id="aui-guide-content" class="solilms-guide-markdown">
                            <template x-for="(step, idx) in steps" :key="'step-' + selectedSlug + '-' + step.slug">
                                <section class="solilms-guide-step"
                                         :class="{ 'hidden': mode === 'single' && idx !== currentStepIndex, 'is-active-step': idx === currentStepIndex }"
                                         :data-step-slug="step.slug"
                                         :data-step-anchor="step.anchor"
                                         :data-step-order="step.order"
                                         :data-image-url="step.imageUrl || ''"
                                         :data-image-alt="step.imageAlt || step.title"
                                         x-html="step.html"></section>
                            </template>
                        </div>
                    </div>
                </div>

                <x-slot:footer>
                    <div class="flex w-full flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2" x-show="steps.length > 1" x-cloak>
                            <button type="button"
                                    id="aui-guide-prev-step"
                                    class="aui-btn aui-btn-secondary aui-btn-sm"
                                    :disabled="currentStepIndex <= 0"
                                    @click="selectStep(currentStepIndex - 1)">
                                <i class="fas fa-chevron-left"></i>
                                <span>{{ __('Étape précédente') }}</span>
                            </button>
                            <button type="button"
                                    id="aui-guide-next-step"
                                    class="aui-btn aui-btn-primary aui-btn-sm"
                                    :disabled="currentStepIndex >= steps.length - 1"
                                    @click="selectStep(currentStepIndex + 1)">
                                <span>{{ __('Étape suivante') }}</span>
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>

                        <button type="button"
                                class="aui-btn aui-btn-secondary aui-btn-sm ml-auto"
                                @click="$store.activeUi.closeModal('aui-guide-modal')">
                            {{ __('Fermer') }}
                        </button>
                    </div>
                </x-slot:footer>
            </x-ui.modal>
        </div>
    @endif
@endauth
