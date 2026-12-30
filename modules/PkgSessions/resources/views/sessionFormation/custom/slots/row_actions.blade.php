@if(auth()->user()?->hasAnyRole([\Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE, \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE, \Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE, 'root']))
    <a :href="'{{ route('sessionFormations.tutorielsValidation', ['sessionFormation' => 0]) }}'.replace('/0/', '/' + item.id + '/')"
       class="aui-btn aui-btn-ghost aui-btn-icon-sm"
       title="{{ __('Validations V1 / Tutoriels (V2, V3)') }}">
        <i class="fas fa-check-double"></i>
    </a>
@endif
