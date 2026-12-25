<?php

namespace Modules\PkgAutorisation\Database\Seeders;

use Modules\PkgAutorisation\Database\Seeders\Base\BaseRoleSeeder;

class RoleSeeder extends BaseRoleSeeder
{
    public function run(): void
    {
        // Il est exécuté par UserSeeder : le premier seeder
        // $this->seedFromCsv();

        // Ajouter le contrôleur, le domaine, les fonctionnalités et leurs permissions
        $this->addDefaultControllerDomainFeatures();
    }
}
