@extends('PkgSessions::sessionFormation._index')

@section('sessionFormation-index')
    @parent
    @if(!($isMany ?? false))
        @can('import-sessionFormation')
            @php
                $channel = $channel ?? 'sessionFormation';
                $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
                $sources = $webImportSources ?? [];
            @endphp
            @if(!empty($sources))
                <template id="{{ $channelSlug }}-web-import-dropdown-tpl">
                    <div class="dropdown mr-2">
                        <button class="btn btn-outline-primary btn-sm dropdown-toggle"
                                type="button"
                                id="{{ $channelSlug }}-webImportDropdown"
                                data-toggle="dropdown"
                                aria-haspopup="true"
                                aria-expanded="false"
                                title="{{ __('Importer depuis le Web (N1, N2, N3)') }}">
                            <i class="fas fa-cloud-download-alt mr-1"></i>
                            <span class="d-none d-md-inline">{{ __('Import Web') }}</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $channelSlug }}-webImportDropdown">
                            <h6 class="dropdown-header">{{ __('Choisir le niveau à importer') }}</h6>
                            @foreach($sources as $code => $src)
                                <a class="dropdown-item" href="{{ route('sessionFormations.importWeb.preview', ['niveau' => $code]) }}">
                                    <i class="fas fa-layer-group text-primary mr-2"></i>
                                    <span>{{ $src['label'] ?? $code }}</span>
                                    <small class="text-muted ml-1">({{ $src['filiere_code'] ?? '' }})</small>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </template>
                <script>
                    (function () {
                        const tpl = document.getElementById(@json($channelSlug . '-web-import-dropdown-tpl'));
                        const card = document.getElementById(@json($channelSlug . '-card-crud'));
                        const actions = card ? card.querySelector('.crud-action') : null;
                        if (tpl && actions && !document.getElementById(@json($channelSlug . '-webImportDropdown'))) {
                            actions.insertBefore(tpl.content.cloneNode(true), actions.firstChild);
                        }
                    })();
                </script>
            @endif
        @endcan
    @endif
@endsection
