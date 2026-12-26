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

        <div x-data="{
                loading: false,
                error: '',
                title: '{{ __('Guide Utilisateur') }}',
                html: '',
                toc: [],
                guides: [],
                selectedSlug: '',
                fullpageUrl: '{{ route('core.guides.index') }}',
                init() {
                    window.openSoliLmsGuide = (slug = null, anchor = null, extraContext = null) => this.loadGuide(slug, anchor, extraContext);
                },
                async loadGuide(slug = null, anchor = null, extraContext = null) {
                    this.loading = true;
                    this.error = '';
                    $store.activeUi.openModal('aui-guide-modal');

                    let url = '{{ url('/admin/guides/show') }}';
                    if (slug && String(slug).trim() !== '') {
                        url += '/' + encodeURIComponent(String(slug).trim());
                    }

                    const pageQuery = new URLSearchParams(window.location.search);
                    const params = new URLSearchParams();
                    const routeName = @js(request()->route()?->getName() ?? '');
                    if (routeName) params.set('route', routeName);
                    if (anchor) params.set('anchor', String(anchor).replace(/^#/, ''));
                    if (extraContext?.viewType || pageQuery.get('viewType')) {
                        params.set('viewType', String(extraContext?.viewType || pageQuery.get('viewType')));
                    }
                    if (extraContext?.apprenant_id || pageQuery.get('apprenant_id')) {
                        params.set('apprenant_id', String(extraContext?.apprenant_id || pageQuery.get('apprenant_id')));
                    }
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
                        this.html = data.html || '';
                        this.toc = Array.isArray(data.toc) ? data.toc : [];
                        this.guides = Array.isArray(data.accessible_guides) ? data.accessible_guides : [];
                        this.selectedSlug = data.slug || '';
                        this.fullpageUrl = data.slug
                            ? '{{ url('/admin/guides/show') }}/' + encodeURIComponent(data.slug)
                            : '{{ route('core.guides.index') }}';

                        this.$nextTick(() => {
                            const contentEl = document.getElementById('aui-guide-content');
                            if (contentEl && typeof window.enhanceSoliLmsGuideCards === 'function') {
                                window.enhanceSoliLmsGuideCards(contentEl);
                            }
                            const clean = String(anchor || '').replace(/^#/, '');
                            if (clean) {
                                const target = contentEl?.querySelector('#' + CSS.escape(clean));
                                target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            }
                        });
                    } catch (err) {
                        this.error = err instanceof Error ? err.message : @js(__('Erreur de chargement.'));
                    } finally {
                        this.loading = false;
                    }
                }
            }">

            <x-ui.modal name="aui-guide-modal" title="{{ __('Guide Utilisateur') }}" size="xl">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3" style="border-color: var(--aui-border);">
                        <h4 class="text-sm font-semibold" style="color: var(--aui-text);" x-text="title"></h4>
                        <div class="flex items-center gap-2">
                            <template x-if="guides.length > 1">
                                <select class="aui-select aui-select-sm w-52"
                                        x-model="selectedSlug"
                                        @change="loadGuide(selectedSlug)">
                                    <template x-for="g in guides" :key="g.slug">
                                        <option :value="g.slug" x-text="g.title"></option>
                                    </template>
                                </select>
                            </template>
                            <a :href="fullpageUrl" class="aui-btn aui-btn-secondary aui-btn-sm" title="{{ __('Ouvrir en pleine page') }}">
                                <i class="fas fa-external-link-alt"></i>
                                <span>{{ __('Pleine page') }}</span>
                            </a>
                        </div>
                    </div>

                    <div x-show="loading" class="flex items-center justify-center gap-2 py-10 text-xs" style="color: var(--aui-text-muted);">
                        <span class="aui-spinner"></span>
                        <span>{{ __('Chargement du guide...') }}</span>
                    </div>

                    <div x-show="error" x-cloak>
                        <x-ui.alert tone="danger">
                            <span x-text="error"></span>
                        </x-ui.alert>
                    </div>

                    <div x-show="!loading && !error" x-cloak class="grid grid-cols-1 gap-4 lg:grid-cols-4">
                        <template x-if="toc.length > 0">
                            <aside class="space-y-1 border-r pr-3 lg:col-span-1" style="border-color: var(--aui-border);">
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                                    {{ __('Sommaire') }}
                                </p>
                                <template x-for="item in toc" :key="item.id">
                                    <a :href="'#' + item.id"
                                       @click.prevent="document.getElementById('aui-guide-content')?.querySelector('#' + CSS.escape(item.id))?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                                       class="aui-nav-link py-1.5 text-xs">
                                        <span class="truncate" x-text="item.title"></span>
                                    </a>
                                </template>
                            </aside>
                        </template>

                        <div id="aui-guide-content"
                             class="prose prose-sm max-w-none space-y-3 text-xs leading-relaxed"
                             :class="toc.length > 0 ? 'lg:col-span-3' : 'lg:col-span-4'"
                             style="color: var(--aui-text);"
                             x-html="html"></div>
                    </div>
                </div>
            </x-ui.modal>
        </div>
    @endif
@endauth
