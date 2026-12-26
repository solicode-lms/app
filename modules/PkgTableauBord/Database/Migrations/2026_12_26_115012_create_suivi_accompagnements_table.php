<?php
// Gapp v3



namespace Modules\PkgTableauBord\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('suivi_accompagnements', function (Blueprint $table) {
            $table->id();
            $table->string('type_remediation');
            $table->boolean('est_traite');
            $table->text('diagnostic');
            $table->text('constat_accompagnement');
            $table->boolean('est_resolu');
            $table->string('reference');

            $table->timestamps();
           
            $table->foreignId('formateur_id')->constrained('formateurs');
            $table->foreignId('realisation_tache_id')->constrained('realisation_taches');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suivi_accompagnements');
    }
};
