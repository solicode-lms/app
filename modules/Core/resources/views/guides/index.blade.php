@extends('layouts.admin-tw')

@section('title', $renderedGuide['title'] ?? __('Guides Utilisateurs'))

@section('content')
    @include('layouts._guide_styles')

    @php
        $stepsList = $renderedGuide['steps'] ?? [];
        $totalSteps = count($stepsList);
        $initialStepIndex = 0;
        foreach ($stepsList as $idx => $stepItem) {
            if (($stepItem['slug'] ?? null) === ($activeStepSlug ?? null)) {
                $initialStepIndex = $idx;
                break;
            }
        }
        $initialStep = $stepsList[$initialStepIndex] ?? null;

        $stepTocItems = [];
        $seenStepOrders = [];
        foreach (($renderedGuide['toc'] ?? []) as $item) {
            $order = $item['stepOrder'] ?? null;
            if ($order !== null && !isset($seenStepOrders[$order])) {
                $seenStepOrders[$order] = true;
                $stepTocItems[] = $item;
            }
        }

        $stepMetaMap = [];
        foreach ($stepsList as $stepItem) {
            $slugKey = $stepItem['slug'] ?? null;
            if ($slugKey) {
                $stepMetaMap[$slugKey] = [
                    'imageUrl' => $stepItem['imageUrl'] ?? null,
                    'imageAlt' => $stepItem['imageAlt'] ?? ($stepItem['title'] ?? ''),
                ];
            }
        }
    @endphp

    <div class="space-y-4">
        {{-- En-tête de page --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="solilms-guide-title-icon">
                    <i class="far fa-question-circle"></i>
                </span>
                <h1 class="text-lg font-semibold" style="color: var(--aui-text);">
                    {{ $renderedGuide['title'] ?? __('Guides Utilisateurs') }}
                </h1>
                @if ($totalSteps > 0)
                    <span id="guide-page-step-counter" class="aui-badge aui-badge-brand aui-tabular">
                        {{ __('Étape') }} {{ $initialStepIndex + 1 }} / {{ $totalSteps }}
                    </span>
                @endif
                @if ($contextLabel && $initialStep && $contextLabel !== ($initialStep['title'] ?? null))
                    <span id="guide-page-context-badge" class="aui-badge aui-badge-info">
                        <i class="fas fa-map-marker-alt text-[10px]"></i>
                        <span>{{ $contextLabel }}</span>
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($totalSteps > 1)
                    <button type="button"
                            id="guide-page-mode-toggle"
                            class="aui-btn aui-btn-secondary aui-btn-sm"
                            data-guide-mode="single">
                        <i class="fas fa-stream"></i>
                        <span id="guide-page-mode-label">{{ __('Workflow complet') }}</span>
                    </button>
                @endif

                @if (count($accessibleGuides) > 3)
                    <select class="aui-select aui-select-sm w-64"
                            aria-label="{{ __('Sélectionner un guide') }}"
                            onchange="if (this.value) window.location.href = this.value;">
                        @foreach ($accessibleGuides as $guideOption)
                            <option value="{{ route('core.guides.index', array_filter(['guide' => $guideOption['slug'], 'route' => $currentRouteName ?? null])) }}"
                                    {{ $guideOption['slug'] === $selectedSlug ? 'selected' : '' }}>
                                {{ $guideOption['title'] }}
                            </option>
                        @endforeach
                    </select>
                @elseif (count($accessibleGuides) > 1)
                    <div class="aui-segmented flex-wrap" role="group" aria-label="{{ __('Sélectionner un guide') }}">
                        @foreach ($accessibleGuides as $guideOption)
                            <a href="{{ route('core.guides.index', array_filter(['guide' => $guideOption['slug'], 'route' => $currentRouteName ?? null])) }}"
                               class="aui-segmented-btn {{ $guideOption['slug'] === $selectedSlug ? 'is-active' : '' }}">
                                {{ $guideOption['title'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if ($renderedGuide === null)
            <x-ui.alert tone="info">
                <i class="fas fa-info-circle mr-1.5"></i>
                {{ __('Le guide sélectionné n\'est pas encore publié.') }}
            </x-ui.alert>
        @else
            <div class="aui-card overflow-hidden" id="guide-page-container" data-initial-step-index="{{ $initialStepIndex }}">
                <div class="solilms-guide-workspace {{ $totalSteps > 1 ? 'is-single-mode' : '' }}" id="guide-page-workspace">
                    @if ($stepTocItems !== [])
                        <aside class="solilms-guide-sidebar" aria-label="{{ __('Workflow') }}">
                            <div class="mb-2 px-2 text-[11px] font-semibold uppercase tracking-wide" style="color: var(--aui-text-muted);">
                                {{ __('Workflow') }}
                            </div>
                            <nav class="space-y-1" id="guide-page-toc">
                                @foreach ($stepTocItems as $item)
                                    @php
                                        $stepOrder = $item['stepOrder'];
                                        $shortTitle = preg_replace('/^Étape\s+\d+\s*[—-]\s*/iu', '', (string) $item['title']);
                                        $isActiveItem = ($stepOrder === ($initialStep['order'] ?? null));
                                    @endphp
                                    <a href="#{{ $item['id'] }}"
                                       data-anchor="{{ $item['id'] }}"
                                       data-step-order="{{ $stepOrder }}"
                                       class="solilms-guide-toc-link guide-page-toc-link flex items-center gap-2 px-2 py-2 {{ $isActiveItem ? 'is-active' : '' }}">
                                        <span class="solilms-guide-step-num">{{ $stepOrder }}</span>
                                        <span class="truncate">{{ $shortTitle }}</span>
                                    </a>
                                @endforeach
                            </nav>
                        </aside>
                    @endif

                    <div class="solilms-guide-content-pane flex flex-col justify-between">
                        <div>
                            <div id="guide-page-content" class="solilms-guide-markdown">
                                {!! $renderedGuide['html'] !!}
                            </div>
                        </div>

                        @if ($totalSteps > 1)
                            <div class="mt-4 flex items-center justify-between border-t pt-3" style="border-color: var(--aui-border);">
                                <button type="button" id="guide-page-prev" class="aui-btn aui-btn-secondary aui-btn-sm" {{ $initialStepIndex <= 0 ? 'disabled' : '' }}>
                                    <i class="fas fa-chevron-left"></i>
                                    <span>{{ __('Étape précédente') }}</span>
                                </button>
                                <button type="button" id="guide-page-next" class="aui-btn aui-btn-primary aui-btn-sm" {{ $initialStepIndex >= $totalSteps - 1 ? 'disabled' : '' }}>
                                    <span>{{ __('Étape suivante') }}</span>
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <script>
                (function () {
                    const container = document.getElementById('guide-page-container');
                    const workspace = document.getElementById('guide-page-workspace');
                    const contentEl = document.getElementById('guide-page-content');
                    if (!container || !contentEl) return;

                    const stepMetaMap = @json($stepMetaMap);
                    if (typeof window.enhanceSoliLmsGuideCards === 'function') {
                        window.enhanceSoliLmsGuideCards(contentEl, stepMetaMap);
                    }

                    const sections = Array.from(contentEl.querySelectorAll('.solilms-guide-step'));
                    const total = sections.length;
                    let currentIndex = Number(container.dataset.initialStepIndex || '0');
                    let mode = 'single';

                    const modeBtn = document.getElementById('guide-page-mode-toggle');
                    const modeLabel = document.getElementById('guide-page-mode-label');
                    const prevBtn = document.getElementById('guide-page-prev');
                    const nextBtn = document.getElementById('guide-page-next');
                    const counterEl = document.getElementById('guide-page-step-counter');
                    const tocLinks = Array.from(document.querySelectorAll('.guide-page-toc-link'));

                    function syncUI(scrollToActive = false) {
                        const activeSection = sections[currentIndex];
                        const activeOrder = activeSection ? Number(activeSection.dataset.stepOrder || '0') : 0;

                        if (workspace && total > 1) {
                            workspace.classList.toggle('is-single-mode', mode === 'single');
                            workspace.classList.toggle('is-full-mode', mode === 'full');
                        }

                        sections.forEach((sec, idx) => {
                            sec.classList.toggle('is-active-step', idx === currentIndex);
                            sec.classList.toggle('hidden', total > 1 && mode === 'single' && idx !== currentIndex);
                        });

                        tocLinks.forEach((link) => {
                            link.classList.toggle('is-active', Number(link.dataset.stepOrder || '0') === activeOrder);
                        });

                        if (counterEl && total > 0) {
                            counterEl.textContent = @json(__('Étape')) + ' ' + (currentIndex + 1) + ' / ' + total;
                        }
                        if (prevBtn) prevBtn.disabled = currentIndex <= 0;
                        if (nextBtn) nextBtn.disabled = currentIndex >= total - 1;
                        if (modeBtn && modeLabel) {
                            modeLabel.textContent = mode === 'single' ? @json(__('Workflow complet')) : @json(__('Étape courante'));
                            modeBtn.classList.toggle('aui-btn-primary', mode === 'full');
                            modeBtn.classList.toggle('aui-btn-secondary', mode !== 'full');
                        }

                        if (scrollToActive && activeSection && mode === 'full') {
                            activeSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }

                    if (modeBtn) {
                        modeBtn.addEventListener('click', () => {
                            mode = mode === 'single' ? 'full' : 'single';
                            syncUI(mode === 'full');
                        });
                    }
                    if (prevBtn) {
                        prevBtn.addEventListener('click', () => {
                            if (currentIndex > 0) {
                                currentIndex--;
                                syncUI(true);
                            }
                        });
                    }
                    if (nextBtn) {
                        nextBtn.addEventListener('click', () => {
                            if (currentIndex < total - 1) {
                                currentIndex++;
                                syncUI(true);
                            }
                        });
                    }

                    tocLinks.forEach((link) => {
                        link.addEventListener('click', (event) => {
                            event.preventDefault();
                            const order = Number(link.dataset.stepOrder || '0');
                            const idx = sections.findIndex((s) => Number(s.dataset.stepOrder || '0') === order);
                            if (idx >= 0) {
                                currentIndex = idx;
                                syncUI(mode === 'full');
                            }
                        });
                    });

                    syncUI(false);
                })();
            </script>
        @endif
    </div>
@endsection
