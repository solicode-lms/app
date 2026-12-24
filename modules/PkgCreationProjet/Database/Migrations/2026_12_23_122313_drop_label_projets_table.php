<?php

namespace Modules\PkgCreationProjet\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('label_realisation_tache');
        Schema::dropIfExists('label_tache');
        Schema::dropIfExists('label_projets');

        if (Schema::hasTable('permissions')) {
            $permissionIds = DB::table('permissions')
                ->where('name', 'like', '%-labelProjet')
                ->orWhere('name', 'like', '%-labelProjets')
                ->pluck('id');

            if ($permissionIds->isNotEmpty()) {
                if (Schema::hasTable('role_has_permissions')) {
                    DB::table('role_has_permissions')
                        ->whereIn('permission_id', $permissionIds)
                        ->delete();
                }

                if (Schema::hasTable('model_has_permissions')) {
                    DB::table('model_has_permissions')
                        ->whereIn('permission_id', $permissionIds)
                        ->delete();
                }

                if (Schema::hasTable('feature_permission')) {
                    DB::table('feature_permission')
                        ->whereIn('permission_id', $permissionIds)
                        ->delete();
                }

                DB::table('permissions')
                    ->whereIn('id', $permissionIds)
                    ->delete();
            }
        }

        if (Schema::hasTable('sys_models')) {
            DB::table('sys_models')
                ->whereIn('name', ['LabelProjet', 'labelProjet', 'label_projets'])
                ->orWhere('model', 'like', '%LabelProjet%')
                ->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
