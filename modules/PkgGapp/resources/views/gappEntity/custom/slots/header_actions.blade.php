{{-- Slot natif Gapp (`header_actions`) : actions CLI + modifications en attente + pont Gapp Studio --}}
@if(!$isMany)
    @if(!empty($canExecuteCli))
        <button type="button"
                class="aui-btn aui-btn-soft aui-btn-sm"
                title="{{ __('Introspecter MySQL vers gapp/schemas/ (gapp sync)') }}"
                @click="window.dispatchEvent(new CustomEvent('gapp-native-cli-action', { detail: { action: 'sync' } }))">
            <i class="fas fa-sync-alt"></i>
            <span class="hidden md:inline">{{ __('Sync SQL') }}</span>
        </button>

        <button type="button"
                class="aui-btn aui-btn-secondary aui-btn-sm"
                title="{{ __('Vérifier les versions .gapp.json (gapp check:version)') }}"
                @click="window.dispatchEvent(new CustomEvent('gapp-native-cli-action', { detail: { action: 'check:version' } }))">
            <i class="fas fa-code-branch"></i>
            <span class="hidden lg:inline">{{ __('Versions') }}</span>
        </button>
    @endif

    <button type="button"
            class="aui-btn aui-btn-soft aui-btn-sm"
            title="{{ __('Directives modifiées en attente & Console CLI') }}"
            x-data="{ pendingCount: {{ (int) ($initialPendingChanges['total_changes'] ?? 0) }} }"
            @gapp-native-pending-updated.window="pendingCount = Number($event.detail?.total_changes ?? 0)"
            @click="window.dispatchEvent(new CustomEvent('gapp-native-open-panel'))">
        <i class="fas fa-terminal"></i>
        <span class="hidden md:inline">{{ __('Console') }}</span>
        <span class="aui-badge aui-badge-warning aui-tabular" x-show="pendingCount > 0" x-cloak x-text="pendingCount"></span>
    </button>

    @if(auth()->user()?->hasAnyRole(['root', 'gapp']) && \Illuminate\Support\Facades\Route::has('vsDirectives.index'))
        <a href="{{ route('vsDirectives.index') }}"
           class="aui-btn aui-btn-primary aui-btn-sm"
           title="{{ __('Ouvrir VS Directives (Studio V2)') }}">
            <i class="fas fa-code"></i>
            <span class="hidden lg:inline">{{ __('VS Directives') }}</span>
        </a>
    @endif

    <a href="{{ route('gappStudio.index') }}"
       class="aui-btn aui-btn-secondary aui-btn-sm"
       title="{{ __('Ouvrir Gapp Studio classique') }}">
        <i class="fas fa-magic"></i>
        <span class="hidden lg:inline">{{ __('Gapp Studio') }}</span>
    </a>
@endif
