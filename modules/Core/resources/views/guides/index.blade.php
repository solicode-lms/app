@extends('layouts.admin-v3')

@section('title', $renderedGuide['title'] ?? __('Guides Utilisateurs'))

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.5rem;">
                <h1 class="m-0">
                    <i class="far fa-question-circle text-info mr-2"></i>
                    {{ $renderedGuide['title'] ?? __('Guides Utilisateurs') }}
                </h1>

                <div class="d-flex flex-wrap align-items-center" style="gap: 0.5rem;">
                    @if (!empty($renderedGuide['steps']) && count($renderedGuide['steps']) > 1)
                        <button type="button"
                                id="guide-page-mode-toggle"
                                class="btn btn-sm btn-outline-info"
                                data-guide-mode="full">
                            <i class="fas fa-crosshairs mr-1"></i>
                            <span id="guide-page-mode-label">{{ __('Étape courante') }}</span>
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
                    {{ __('Le fichier Markdown du guide sélectionné n\'est pas encore publié.') }}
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
                @endphp

                <div class="row" id="guide-page-container" data-initial-step-index="{{ $initialStepIndex }}">
                    @if (!empty($renderedGuide['toc']))
                        <div class="col-md-4 col-lg-3 mb-3">
                            <div class="card card-outline card-info sticky-top" style="top: 1rem;">
                                <div class="card-header py-2">
                                    <h3 class="card-title font-weight-bold mb-0">
                                        <i class="fas fa-list-ol mr-1"></i>
                                        {{ __('Workflow') }}
                                    </h3>
                                </div>
                                <div class="list-group list-group-flush" id="guide-page-toc">
                                    @php $seenStepOrders = []; @endphp
                                    @foreach ($renderedGuide['toc'] as $item)
                                        @php
                                            $stepOrder = $item['stepOrder'] ?? null;
                                            $showNumber = $stepOrder !== null && !isset($seenStepOrders[$stepOrder]);
                                            if ($showNumber) {
                                                $seenStepOrders[$stepOrder] = true;
                                            }
                                            $isActiveItem = ($activeAnchor === $item['id'])
                                                || ($activeAnchor === null && $stepOrder === ($initialStep['order'] ?? null));
                                        @endphp
                                        <a href="#{{ $item['id'] }}"
                                           data-anchor="{{ $item['id'] }}"
                                           data-step-order="{{ $stepOrder }}"
                                           class="list-group-item list-group-item-action py-2 d-flex align-items-start guide-page-toc-link {{ $isActiveItem ? 'active' : '' }}"
                                           @if(!$showNumber && ($item['level'] ?? 2) > 2)
                                               style="padding-left: {{ 1.5 + (($item['level'] ?? 2) - 2) * 0.65 }}rem;"
                                           @endif>
                                            @if($showNumber)
                                                <span class="badge badge-light border text-info mr-2 mt-1">{{ $stepOrder }}</span>
                                            @endif
                                            <span>{{ $item['title'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="{{ !empty($renderedGuide['toc']) ? 'col-md-8 col-lg-9' : 'col-12' }}">
                        <div class="card">
                            <div class="card-body">
                                @if ($contextLabel || $totalSteps > 0)
                                    <div class="alert alert-info py-2 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.5rem;">
                                        <div class="small mb-0">
                                            <i class="fas fa-map-marker-alt mr-1"></i>
                                            <strong>{{ __('Contexte :') }}</strong>
                                            <span id="guide-page-context-label">{{ $contextLabel ?? ($initialStep['title'] ?? $renderedGuide['title']) }}</span>
                                        </div>
                                        @if ($totalSteps > 0)
                                            <span id="guide-page-step-counter" class="badge badge-light text-dark border">
                                                {{ __('Étape') }} {{ $initialStepIndex + 1 }} / {{ $totalSteps }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                <div id="guide-page-content" class="solilms-guide-markdown">
                                    {!! $renderedGuide['html'] !!}
                                </div>

                                @if ($totalSteps > 1)
                                    <div class="d-flex justify-content-between align-items-center pt-3 mt-3 border-top">
                                        <button type="button" id="guide-page-prev" class="btn btn-sm btn-outline-secondary" {{ $initialStepIndex <= 0 ? 'disabled' : '' }}>
                                            <i class="fas fa-chevron-left mr-1"></i>
                                            {{ __('Étape précédente') }}
                                        </button>
                                        <button type="button" id="guide-page-next" class="btn btn-sm btn-outline-info" {{ $initialStepIndex >= $totalSteps - 1 ? 'disabled' : '' }}>
                                            {{ __('Étape suivante') }}
                                            <i class="fas fa-chevron-right ml-1"></i>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if ($totalSteps > 1)
                    <script>
                        (function () {
                            const container = document.getElementById('guide-page-container');
                            const contentEl = document.getElementById('guide-page-content');
                            if (!container || !contentEl) return;

                            const sections = Array.from(contentEl.querySelectorAll('.solilms-guide-step'));
                            const total = sections.length;
                            let currentIndex = Number(container.dataset.initialStepIndex || '0');
                            let mode = 'full';

                            const modeBtn = document.getElementById('guide-page-mode-toggle');
                            const modeLabel = document.getElementById('guide-page-mode-label');
                            const prevBtn = document.getElementById('guide-page-prev');
                            const nextBtn = document.getElementById('guide-page-next');
                            const counterEl = document.getElementById('guide-page-step-counter');
                            const contextLabelEl = document.getElementById('guide-page-context-label');
                            const tocLinks = Array.from(document.querySelectorAll('.guide-page-toc-link'));

                            function syncUI(scrollToActive = false) {
                                const activeSection = sections[currentIndex];
                                const activeOrder = activeSection ? Number(activeSection.dataset.stepOrder || '0') : 0;

                                sections.forEach((sec, idx) => {
                                    sec.classList.toggle('is-active-step', idx === currentIndex);
                                    sec.classList.toggle('d-none', mode === 'single' && idx !== currentIndex);
                                });

                                tocLinks.forEach((link) => {
                                    link.classList.toggle('active', Number(link.dataset.stepOrder || '0') === activeOrder);
                                });

                                if (counterEl) {
                                    counterEl.textContent = @json(__('Étape')) + ' ' + (currentIndex + 1) + ' / ' + total;
                                }
                                if (contextLabelEl && activeSection) {
                                    const heading = activeSection.querySelector('h1, h2, h3');
                                    if (heading && heading.textContent.trim() !== '') {
                                        contextLabelEl.textContent = heading.textContent.trim();
                                    }
                                }
                                if (prevBtn) prevBtn.disabled = currentIndex <= 0;
                                if (nextBtn) nextBtn.disabled = currentIndex >= total - 1;
                                if (modeBtn && modeLabel) {
                                    modeLabel.textContent = mode === 'single' ? @json(__('Workflow complet')) : @json(__('Étape courante'));
                                    modeBtn.classList.toggle('btn-info', mode === 'single');
                                    modeBtn.classList.toggle('btn-outline-info', mode !== 'single');
                                }

                                if (scrollToActive && activeSection) {
                                    activeSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                }
                            }

                            if (modeBtn) {
                                modeBtn.addEventListener('click', () => {
                                    mode = mode === 'single' ? 'full' : 'single';
                                    syncUI(true);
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
                                link.addEventListener('click', () => {
                                    const order = Number(link.dataset.stepOrder || '0');
                                    const idx = sections.findIndex((s) => Number(s.dataset.stepOrder || '0') === order);
                                    if (idx >= 0) {
                                        currentIndex = idx;
                                        syncUI(false);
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
