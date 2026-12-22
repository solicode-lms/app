@extends('layouts.admin-v3')

@section('title', $renderedGuide['title'] ?? __('Guides Utilisateurs'))

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h1 class="m-0">
                    <i class="far fa-question-circle text-info mr-2"></i>
                    {{ $renderedGuide['title'] ?? __('Guides Utilisateurs') }}
                </h1>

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
    </section>

    <section class="content">
        <div class="container-fluid">
            @if ($renderedGuide === null)
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i>
                    {{ __('Le fichier Markdown du guide sélectionné n\'est pas encore publié.') }}
                </div>
            @else
                <div class="row">
                    @if (!empty($renderedGuide['toc']))
                        <div class="col-md-4 col-lg-3 mb-3">
                            <div class="card card-outline card-info sticky-top" style="top: 1rem;">
                                <div class="card-header py-2">
                                    <h3 class="card-title font-weight-bold mb-0">
                                        <i class="fas fa-list-ul mr-1"></i>
                                        {{ __('Sommaire') }}
                                    </h3>
                                </div>
                                <div class="list-group list-group-flush">
                                    @foreach ($renderedGuide['toc'] as $item)
                                        <a href="#{{ $item['id'] }}"
                                           class="list-group-item list-group-item-action py-2 {{ $activeAnchor === $item['id'] ? 'active' : '' }}"
                                           style="padding-left: {{ 0.75 + max(0, $item['level'] - 2) * 0.75 }}rem;">
                                            {{ $item['title'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="{{ !empty($renderedGuide['toc']) ? 'col-md-8 col-lg-9' : 'col-12' }}">
                        <div class="card">
                            <div class="card-body solilms-guide-markdown">
                                {!! $renderedGuide['html'] !!}
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
