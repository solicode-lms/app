{{-- Slot natif Gapp (`header_actions`) sur GappPackage : navigation rapide PkgGapp + VS Directives --}}
@if(!$isMany)
    <a href="{{ route('gappEntities.index') }}" class="aui-btn aui-btn-soft aui-btn-sm">
        <i class="fas fa-cubes"></i>
        <span class="hidden md:inline">{{ __('Entités') }}</span>
    </a>
    <a href="{{ route('gappAppliedDirectives.index') }}" class="aui-btn aui-btn-soft aui-btn-sm">
        <i class="fas fa-sliders-h"></i>
        <span class="hidden md:inline">{{ __('Directives') }}</span>
    </a>
    @if(auth()->user()?->hasAnyRole(['root', 'gapp']) && \Illuminate\Support\Facades\Route::has('vsDirectives.index'))
        <a href="{{ route('vsDirectives.index') }}" class="aui-btn aui-btn-primary aui-btn-sm">
            <i class="fas fa-code"></i>
            <span class="hidden lg:inline">{{ __('VS Directives') }}</span>
        </a>
    @endif
@endif
