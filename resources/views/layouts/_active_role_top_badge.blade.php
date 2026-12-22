@if (Auth::check())
    @php
        $topActiveRoleService = app(\Modules\Core\Services\ActiveRoleService::class);
        $topAuthUser = Auth::user();
        $topActiveRole = $topAuthUser instanceof \Modules\PkgAutorisation\Models\User
            ? $topActiveRoleService->getActiveRole($topAuthUser)
            : null;
    @endphp
    @if ($topActiveRole !== null)
        @php
            $topActiveRoleLabel = $topActiveRoleService->getRoleLabel($topActiveRole);
        @endphp
        <li class="nav-item d-flex align-items-center mr-2" data-role-indicator="top">
            <form action="{{ route('core.active-role.switch') }}" method="POST" class="d-inline-flex align-items-center m-0">
                @csrf
                <input type="hidden" name="role" value="">
                <span class="badge badge-warning text-dark px-2 py-1 d-inline-flex align-items-center"
                      title="{{ __('Vue isolée sur le rôle : :role', ['role' => $topActiveRoleLabel]) }}">
                    <i class="fas fa-user-tag mr-1"></i>
                    <span>{{ $topActiveRoleLabel }}</span>
                    <button type="submit"
                            class="btn btn-link btn-xs text-dark p-0 ml-2"
                            style="line-height: 1;"
                            title="{{ __('Revenir à tous mes rôles') }}"
                            aria-label="{{ __('Revenir à tous mes rôles') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </span>
            </form>
        </li>
    @endif
@endif
