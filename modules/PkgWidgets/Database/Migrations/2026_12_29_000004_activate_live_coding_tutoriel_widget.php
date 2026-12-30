<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        if (class_exists(WidgetService::class)) {
            app(WidgetService::class)->syncFromRegistry();
        }

        $widget = Widget::where('reference', 'LiveCodingTutorielWidget')->first();
        if ($widget) {
            $widget->update([
                'name' => 'Live Coding Tutoriel',
                'label' => 'Live Coding Tutoriel : présentateur & suiveurs',
                'is_active' => true,
                'is_default_visible' => true,
                'type' => 'table',
                'section' => 'suivi_taches',
            ]);

            $roleIds = Role::whereIn('name', [
                Role::FORMATEUR_ROLE,
                Role::ADMIN_FORMATEUR_ROLE,
                Role::APPRENANT_ROLE,
                Role::RESPONSABLE_FORMATION_ROLE,
                'root',
            ])->pluck('id')->all();

            if (!empty($roleIds)) {
                $widget->roles()->syncWithoutDetaching($roleIds);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        Widget::where('reference', 'LiveCodingTutorielWidget')->update([
            'is_active' => false,
        ]);
    }
};
