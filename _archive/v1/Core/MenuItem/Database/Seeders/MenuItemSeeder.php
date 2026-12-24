<?php

namespace Modules\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Services\MenuItemService;

class MenuItemSeeder extends Seeder
{
    public static int $order = 1100;

    public function run(): void
    {
        if (!Schema::hasTable('menu_items')) {
            return;
        }

        $summary = app(MenuItemService::class)->syncFromCode();

        $this->command?->info(sprintf(
            'MenuItemSeeder : %d créé(s), %d mis à jour, %d désactivé(s), %d inchangé(s).',
            $summary['created'],
            $summary['updated'],
            $summary['deactivated'],
            $summary['existing']
        ));
    }
}
