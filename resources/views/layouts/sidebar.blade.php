<aside class="main-sidebar sidebar-dark-info elevation-4">
    {{-- Logo --}}
    <a href="{{ route('dashbaord') }}" class="brand-link">
        <img src="{{ asset('images/logo.png') }}" alt="logo ofppt" class="brand-image img-circle  style="opacity: .2"">
        <span class="brand-text font-weight-light">SoliLMS</span>
        <span class="brand-text font-weight-light"> {{ $uiContext['annee_formation'] ?? (isset($sessionState) ? ($sessionState->all()['user_annee_formation'] ?? '') : session('user_annee_formation', '')) }} </span>
    </a>
    <div class="sidebar">
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
              <img src="{{ asset('images/man.png') }}" class="img-circle elevation-2" alt="User Image">
            </div>
            <div class="info" style="min-width: 0; flex: 1;">
              <a href="{{ route('profiles.index', ['modal' => 'edit', 'id' => Auth::user()?->profile?->id ?? Auth::id()]) }}" class="d-block text-truncate ">
                @if (Auth::check() && Auth::user()->name)
                    {{ Auth::user()->name }} 
                @endif
              </a>
              @include('layouts._role_switcher')
            </div>
        </div>
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column nav-flat nav-child-indent nav-legacy" data-widget="treeview" role="menu"
                data-accordion="false"
                id="menu-side-bar"
                >
                @php
                    $sidebarViewVars = \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']);
                @endphp
                {!! app(\Modules\Core\Services\ActiveRoleService::class)->withUiScope(
                    static fn () => view('layouts.menu-sidebar', $sidebarViewVars)->render()
                ) !!}
            </ul>
        </nav>
    </div>
</aside>
