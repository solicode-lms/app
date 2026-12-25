@extends('layouts.admin-v3')

@section('title', $renderedGuide['title'] ?? __('Guides Utilisateurs'))

@section('content')
    @include('layouts._guide_styles')

    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.5rem;">
                <h1 class="m-0 d-flex align-items-center" style="gap: 0.6rem; font-size: 1.45rem;">
                    <span class="solilms-guide-title-icon">
                        <i class="far fa-question-circle"></i>
                    </span>
                    <span>{{ $renderedGuide['title'] ?? __('Guides Utilisateurs') }}</span>
                    @if (!empty($renderedGuide['steps']))
                        <span id="guide-page-step-counter" class="badge badge-light text-secondary border font-weight-normal" style="font-size: 0.8rem;">
                            {{ __('Étape') }} 1 / {{ count($renderedGuide['steps']) }}
                        </span>
                    @endif
                </h1>

                <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                    @if (!empty($renderedGuide['steps']) && count($renderedGuide['steps']) > 1)
                        <button type="button"
                                id="guide-page-mode-toggle"
                                class="btn btn-sm btn-outline-info"
                                data-guide-mode="single">
                            <i class="fas fa-stream mr-1"></i>
                            <span id="guide-page-mode-label">{{ __('Workflow complet') }}</span>
                        </button>
                    @endif

                    @if (count($accessibleGuides) > 1)
                        <div class="btn-group flex-wrap" role="group" aria-label="{{ __('Sélectionner un guide') }}">
                            @foreach ($accessibleGuides as $guideOption)
                                <a href="{{ route('core.guides.index', ['guide' => $guideOption['slug']]) }}"
                                   class="btn btn-sm {{ $guideOption['slug'] === $selectedSlug ? 'btn-info' : 'btn-outline-secondary' }}">
                                    {{ $guideOption['title'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if ($renderedGuide === null)
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i>
                    {{ __('Le guide sélectionné n\'est pas encore publié.') }}
                </div>
            @else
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
                @endphp

                <div class="card shadow-sm border" id="guide-page-container" data-initial-step-index="{{ $initialStepIndex }}" style="border-radius: 0.75rem; overflow: hidden;">
                    <div class="solilms-guide-workspace {{ $totalSteps > 1 ? 'is-single-mode' : '' }}" id="guide-page-workspace">
                        @if ($stepTocItems !== [])
                            <aside class="solilms-guide-sidebar" aria-label="{{ __('Workflow') }}">
                                <div class="font-weight-bold text-uppercase text-muted small mb-2 px-2" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                                    {{ __('Workflow') }}
                                </div>
                                <div class="list-group list-group-flush" id="guide-page-toc">
                                    @foreach ($stepTocItems as $item)
                                        @php
                                            $stepOrder = $item['stepOrder'];
                                            $shortTitle = preg_replace('/^Étape\s+\d+\s*[—-]\s*/iu', '', (string) $item['title']);
                                            $isActiveItem = ($stepOrder === ($initialStep['order'] ?? null));
                                        @endphp
                                        <a href="#{{ $item['id'] }}"
                                           data-anchor="{{ $item['id'] }}"
                                           data-step-order="{{ $stepOrder }}"
                                           class="list-group-item list-group-item-action py-2 px-2 d-flex align-items-center solilms-guide-toc-link guide-page-toc-link {{ $isActiveItem ? 'is-active' : '' }}">
                                            <span class="solilms-guide-step-num mr-2">{{ $stepOrder }}</span>
                                            <span class="text-truncate">{{ $shortTitle }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </aside>
                        @endif

                        <div class="solilms-guide-content-pane d-flex flex-column justify-content-between">
                            <div>
                                @if ($contextLabel && $initialStep && $contextLabel !== ($initialStep['title'] ?? null))
                                    <div class="small text-muted mb-2" id="guide-page-context-banner">
                                        <i class="fas fa-map-marker-alt text-info mr-1"></i>
                                        <span id="guide-page-context-label">{{ $contextLabel }}</span>
                                    </div>
                                @endif

                                <div id="guide-page-content" class="solilms-guide-markdown">
                                    {!! $renderedGuide['html'] !!}
                                </div>
                            </div>

                            @if ($totalSteps > 1)
                                <div class="d-flex justify-content-between align-items-center pt-3 mt-3 border-top">
                                    <button type="button" id="guide-page-prev" class="btn btn-sm btn-outline-secondary" {{ $initialStepIndex <= 0 ? 'disabled' : '' }}>
                                        <i class="fas fa-chevron-left mr-1"></i>
                                        {{ __('Étape précédente') }}
                                    </button>
                                    <button type="button" id="guide-page-next" class="btn btn-sm btn-info" {{ $initialStepIndex >= $totalSteps - 1 ? 'disabled' : '' }}>
                                        {{ __('Étape suivante') }}
                                        <i class="fas fa-chevron-right ml-1"></i>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($totalSteps > 1)
                    <script>
                        (function () {
                            const container = document.getElementById('guide-page-container');
                            const workspace = document.getElementById('guide-page-workspace');
                            const contentEl = document.getElementById('guide-page-content');
                            if (!container || !contentEl) return;

                            if (typeof window.enhanceSoliLmsGuideCards === 'function') {
                                window.enhanceSoliLmsGuideCards(contentEl);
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

                                if (workspace) {
                                    workspace.classList.toggle('is-single-mode', mode === 'single');
                                    workspace.classList.toggle('is-full-mode', mode === 'full');
                                }

                                sections.forEach((sec, idx) => {
                                    sec.classList.toggle('is-active-step', idx === currentIndex);
                                    sec.classList.toggle('d-none', mode === 'single' && idx !== currentIndex);
                                });

                                tocLinks.forEach((link) => {
                                    link.classList.toggle('is-active', Number(link.dataset.stepOrder || '0') === activeOrder);
                                });

                                if (counterEl) {
                                    counterEl.textContent = @json(__('Étape')) + ' ' + (currentIndex + 1) + ' / ' + total;
                                }
                                if (prevBtn) prevBtn.disabled = currentIndex <= 0;
                                if (nextBtn) nextBtn.disabled = currentIndex >= total - 1;
                                if (modeBtn && modeLabel) {
                                    modeLabel.textContent = mode === 'single' ? @json(__('Workflow complet')) : @json(__('Étape courante'));
                                    modeBtn.classList.toggle('btn-info', mode === 'full');
                                    modeBtn.classList.toggle('btn-outline-info', mode !== 'full');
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
            @endif
        </div>
    </section>
@endsection
