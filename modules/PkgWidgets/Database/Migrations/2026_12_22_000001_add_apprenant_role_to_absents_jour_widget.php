<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgWidgets\Widgets\Planning\AbsentsJourWidget;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('widgets') || !Schema::hasTable('roles') || !Schema::hasTable('role_widget')) {
            return;
        }

        $widget = DB::table('widgets')->where('reference', 'AbsentsJourWidget')->first();
        $role = DB::table('roles')->where('name', Role::APPRENANT_ROLE)->first();

        if ($widget && $role) {
            $exists = DB::table('role_widget')
                ->where('widget_id', $widget->id)
                ->where('role_id', $role->id)
                ->exists();

            if (!$exists) {
                DB::table('role_widget')->insert([
                    'widget_id' => $widget->id,
                    'role_id' => $role->id,
                ]);
            }
        }

        if ($widget) {
            $handler = new AbsentsJourWidget();
            $updates = [];

            if (Schema::hasColumn('widgets', 'definition_metier')) {
                $updates['definition_metier'] = $handler->defaultDefinitionMetier();
            }
            if (Schema::hasColumn('widgets', 'formule_label')) {
                $updates['formule_label'] = $handler->defaultFormuleLabel();
            }

            if (!empty($updates)) {
                DB::table('widgets')
                    ->where('id', $widget->id)
                    ->update($updates);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('widgets') || !Schema::hasTable('roles') || !Schema::hasTable('role_widget')) {
            return;
        }

        $widget = DB::table('widgets')->where('reference', 'AbsentsJourWidget')->first();
        $role = DB::table('roles')->where('name', Role::APPRENANT_ROLE)->first();

        if ($widget && $role) {
            DB::table('role_widget')
                ->where('widget_id', $widget->id)
                ->where('role_id', $role->id)
                ->delete();
        }
    }
};
