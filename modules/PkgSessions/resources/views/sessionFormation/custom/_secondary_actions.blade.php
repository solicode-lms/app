@can('import-sessionFormation')
    @php
        $sources = $webImportSources ?? [];
    @endphp
    @if(!empty($sources))
        <div class="aui-crud-subbar-label">
            <i class="fas fa-cloud-download-alt text-[11px]"></i>
            <span>{{ __('Importation autoformations (Web)') }}</span>
        </div>

        <div id="{{ ($channelSlug ?? 'sessionFormation') }}-webImportDropdown" class="aui-crud-subbar-group">
            @foreach($sources as $code => $src)
                <a href="{{ route('sessionFormations.importWeb.preview', ['niveau' => $code]) }}"
                   class="aui-btn aui-btn-soft aui-btn-sm"
                   title="{{ __('Prévisualiser et importer les modifications depuis le site d’autoformation') }} ({{ $src['label'] ?? $code }})">
                    <i class="fas fa-cloud-download-alt"></i>
                    <span>{{ $src['label'] ?? $code }}</span>
                    @if(!empty($src['filiere_code']))
                        <span class="aui-badge aui-badge-neutral ml-0.5 text-[10px]">{{ $src['filiere_code'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
@endcan
