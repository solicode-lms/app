<?php

namespace Modules\PkgAutorisation\Database\Seeders;

use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\PkgAutorisation\Database\Seeders\Base\BaseUserSeeder;
use Modules\PkgAutorisation\Models\User;

class UserSeeder extends BaseUserSeeder
{
    public function seedFromCsv(): void
    {
        $roleSeeder = new RoleSeeder();
        $roleSeeder->seedFromCsv();

        $sysModuleSeeder = new SysModuleSeeder();
        $sysModuleSeeder->seedFromCsv();

        $csvFile = fopen(base_path('modules/PkgAutorisation/Database/data/users.csv'), 'r');
        $firstline = true;

        while (($data = fgetcsv($csvFile)) !== false) {
            if (!$firstline) {
                User::create([
                    'name' => $data[0],
                    'email' => $data[1],
                    'password' => $data[2],
                ])->assignRole($data[3]);
            }
            $firstline = false;
        }

        fclose($csvFile);
    }
}
