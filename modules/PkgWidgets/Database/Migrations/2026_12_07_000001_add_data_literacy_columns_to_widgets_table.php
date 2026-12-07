<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute les métadonnées Data Literacy sur la table `widgets`.
     */
    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        Schema::table('widgets', function (Blueprint $table) {
            if (!Schema::hasColumn('widgets', 'definition_metier')) {
                $table->text('definition_metier')->nullable()->after('label');
            }
            if (!Schema::hasColumn('widgets', 'formule_label')) {
                $table->string('formule_label')->nullable()->after('definition_metier');
            }
        });
    }

    /**
     * Supprime les métadonnées Data Literacy de la table `widgets`.
     */
    public function down(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        Schema::table('widgets', function (Blueprint $table) {
            if (Schema::hasColumn('widgets', 'formule_label')) {
                $table->dropColumn('formule_label');
            }
            if (Schema::hasColumn('widgets', 'definition_metier')) {
                $table->dropColumn('definition_metier');
            }
        });
    }
};
