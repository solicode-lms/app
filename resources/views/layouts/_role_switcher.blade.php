@php
    $authUser = Auth::user();
    $activeRoleService = app(\Modules\Core\Services\ActiveRoleService::class);
    $availableRoles = $authUser instanceof \Modules\PkgAutorisation\Models\User
        ? $activeRoleService->getAvailableRoles($authUser)
        : collect();
    $isMultiRole = $availableRoles->count() >= 2;
    $activeRole = $isMultiRole ? $activeRoleService->getActiveRole($authUser) : null;
@endphp

@if ($authUser)
    @if ($isMultiRole)
        <div class="mt-2" style="white-space: normal;" data-role-switcher="aside">
            <form action="{{ route('core.active-role.switch') }}" method="POST" class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                @csrf
                <button type="submit"
                        name="role"
                        value=""
                        class="btn btn-xs {{ $activeRole === null ? 'btn-info font-weight-bold' : 'btn-outline-secondary text-light' }} mb-1"
                        title="{{ __('Afficher tous mes rôles') }}">
                    <i class="fas fa-layer-group mr-1"></i>{{ __('Tous mes rôles') }}
                </button>
                @foreach ($availableRoles as $role)
                    @php
                        $isSelected = $activeRole === $role->name;
                        $roleLabel = $activeRoleService->getRoleLabel($role->name);
                    @endphp
                    <button type="submit"
                            name="role"
                            value="{{ $role->name }}"
                            class="btn btn-xs {{ $isSelected ? 'btn-warning text-dark font-weight-bold' : 'btn-outline-info text-light' }} mb-1"
                            title="{{ __('Isoler la vue : :role', ['role' => $roleLabel]) }}">
                        {{ $roleLabel }}
                    </button>
                @endforeach
            </form>
        </div>
    @elseif ($availableRoles->isNotEmpty())
        <div class="mt-1 d-flex flex-wrap" style="white-space: normal;">
            @foreach ($availableRoles as $role)
                <span class="badge badge-info text-xs mr-1 mb-1">
                    {{ $activeRoleService->getRoleLabel($role->name) }}
                </span>
            @endforeach
        </div>
    @endif
@endif
