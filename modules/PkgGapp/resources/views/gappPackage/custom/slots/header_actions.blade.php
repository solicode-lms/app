{{-- Slot natif Gapp (`header_actions`) sur GappPackage : navigation rapide Studio natif + Gapp Studio --}}
@if(!$isMany)
    <a href="{{ route('gappEntities.index') }}" class="aui-btn aui-btn-soft aui-btn-sm">
        <i class="fas fa-cubes"></i>
        <span class="hidden md:inline">{{ __('Entités') }}</span>
    </a>
    <a href="{{ route('gappAppliedDirectives.index') }}" class="aui-btn aui-btn-soft aui-btn-sm">
        <i class="fas fa-sliders-h"></i>
        <span class="hidden md:inline">{{ __('Directives') }}</span>
    </a>
    <a href="{{ route('gappStudio.index') }}" class="aui-btn aui-btn-secondary aui-btn-sm">
        <i class="fas fa-magic"></i>
        <span class="hidden lg:inline">{{ __('Gapp Studio') }}</span>
    </a>
@endif
