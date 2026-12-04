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
            <div class="info">
              <a href="{{ route('profiles.index',  ['action' => 'edit' ,'id' => Auth::user()->id]) }}" class="d-block text-truncate ">
                @if (Auth::check() && Auth::user()->name)
                    {{ Auth::user()->name }} 
                @endif
              </a>
              @if (Auth::check() && Auth::user()->roles)
                <div class="mt-1 d-flex flex-wrap">
                    @foreach(Auth::user()->roles as $role)
                        <span class="badge badge-info text-xs mr-1 mb-1">
                            {{ \Illuminate\Support\Facades\Lang::has('PkgAutorisation::role.' . $role->name) ? __('PkgAutorisation::role.' . $role->name) : ucfirst($role->name) }}
                        </span>
                    @endforeach
                </div>
              @endif
            </div>
        </div>
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column nav-flat nav-child-indent nav-legacy" data-widget="treeview" role="menu"
                data-accordion="false"
                id="menu-side-bar"
                >
                @include('layouts.menu-sidebar')
            </ul>
        </nav>
    </div>
</aside>
