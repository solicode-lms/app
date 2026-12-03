<?php

namespace Modules\PkgAbsences\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Core\Database\Seeders\Base\BaseSysModuleSeeder;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// TODO : Il faut vérifier est ce que on a pas double executoin des seeder loard de l'initalisation de l'application
// car ce fichier appelle des seeder qui exsite déja
class PkgAbsencesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        if (!SysModule::where('slug', 'PkgAbsences')->exists()) {
            (new BaseSysModuleSeeder())->seedFromCsv();
        }

        (new EmploiTempSeeder())->run();
        (new SeancePlanningSeeder())->run();
        (new SeanceFormationSeeder())->run();
        (new PresenceSeeder())->run();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $formateurActions = ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'dataCalcul', 'getData'];
        $formateurControllers = ['emploiTemp', 'seancePlanning', 'seanceFormation'];

        $formateurPermissions = [
            'index-presence',
            'show-presence',
            'getData-presence',
            'export-presence',
        ];
        foreach ($formateurControllers as $controller) {
            foreach ($formateurActions as $action) {
                $formateurPermissions[] = "{$action}-{$controller}";
            }
        }

        $revokedFormateurPermissions = [
            'create-presence',
            'store-presence',
            'edit-presence',
            'update-presence',
            'destroy-presence',
            'dataCalcul-presence',
        ];

        $apprenantPermissions = [
            'index-presence',
            'show-presence',
            'getData-presence',
        ];

        $formateurRole = Role::where('name', Role::FORMATEUR_ROLE)->first();
        if ($formateurRole) {
            $perms = Permission::whereIn('name', $formateurPermissions)->pluck('name')->all();
            $formateurRole->givePermissionTo($perms);

            $revokedPerms = Permission::whereIn('name', $revokedFormateurPermissions)->pluck('name')->all();
            if (!empty($revokedPerms)) {
                $formateurRole->revokePermissionTo($revokedPerms);
            }
        }

        $apprenantRole = Role::where('name', Role::APPRENANT_ROLE)->first();
        if ($apprenantRole) {
            $perms = Permission::whereIn('name', $apprenantPermissions)->pluck('name')->all();
            $apprenantRole->givePermissionTo($perms);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
