@can('import-sessionFormation')
    @php
        $sources = $webImportSources ?? [];
    @endphp
    @if(!empty($sources))
        <div class="aui-crud-subbar-label">
            <i class="fas fa-cloud-download-alt text-[11px]"></i>
            <span>{{ __('Importation depuis le Web') }}</span>
        </div>

        <div class="aui-crud-subbar-group">
            <x-ui.dropdown align="right" width="w-64">
                <x-slot:trigger>
                    <button type="button"
                            id="{{ ($channelSlug ?? 'sessionFormation') }}-webImportDropdown"
                            class="aui-btn aui-btn-soft aui-btn-sm"
                            title="{{ __('Importer depuis le Web (N1, N2, N3)') }}">
                        <i class="fas fa-cloud-download-alt"></i>
                        <span>{{ __('Import Web') }}</span>
                        <i class="fas fa-chevron-down text-[10px] opacity-70"></i>
                    </button>
                </x-slot:trigger>

                <div class="border-b px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide"
                     style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                    {{ __('Choisir le niveau à importer') }}
                </div>

                @foreach($sources as $code => $src)
                    <a href="{{ route('sessionFormations.importWeb.preview', ['niveau' => $code]) }}"
                       class="flex items-center justify-between gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                       style="color: var(--aui-text);">
                        <span class="flex min-w-0 items-center gap-2">
                            <i class="fas fa-layer-group shrink-0" style="color: var(--aui-brand);"></i>
                            <span class="truncate font-medium">{{ $src['label'] ?? $code }}</span>
                        </span>
                        @if(!empty($src['filiere_code']))
                            <span class="aui-badge aui-badge-neutral shrink-0">{{ $src['filiere_code'] }}</span>
                        @endif
                    </a>
                @endforeach
            </x-ui.dropdown>
        </div>
    @endif
@endcan
