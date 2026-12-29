<?php

namespace Modules\PkgAutorisation\Database\Seeders;

use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\PkgAutorisation\Database\Seeders\Base\BaseUserSeeder;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;

class UserSeeder extends BaseUserSeeder
{
    public function seedFromCsv(): void
    {
        $roleSeeder = new RoleSeeder();
        $roleSeeder->seedFromCsv();

        $sysModuleSeeder = new SysModuleSeeder();
        $sysModuleSeeder->seedFromCsv();

        $filePath = base_path('modules/PkgAutorisation/Database/data/users.csv');
        if (!file_exists($filePath) || filesize($filePath) === 0) {
            return;
        }

        $csvFile = fopen($filePath, 'r');
        if (!$csvFile) {
            return;
        }

        $firstline = true;

        while (($data = fgetcsv($csvFile)) !== false) {
            if ($firstline) {
                $firstline = false;
                continue;
            }

            $name = trim((string) ($data[0] ?? ''));
            $email = trim((string) ($data[1] ?? ''));
            $password = (string) ($data[2] ?? '');
            $roleName = trim((string) ($data[3] ?? ''));
            $mustChangeRaw = trim((string) ($data[4] ?? ''));

            if ($email === '' || $name === '') {
                continue;
            }

            $mustChangePassword = $mustChangeRaw !== ''
                ? filter_var($mustChangeRaw, FILTER_VALIDATE_BOOLEAN)
                : true;

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => $password,
                    'must_change_password' => $mustChangePassword,
                    'reference' => $email,
                ]
            );

            if ($roleName !== '') {
                $role = Role::firstOrCreate(
                    ['name' => $roleName, 'guard_name' => 'web'],
                    ['reference' => $roleName]
                );
                if (!$user->hasRole($roleName)) {
                    $user->assignRole($role);
                }
            }
        }

        fclose($csvFile);
    }
}
