<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supprime la table `snapshot_indicateur_recherches` (fonctionnalité retirée du périmètre).
     */
    public function up(): void
    {
        Schema::dropIfExists('snapshot_indicateur_recherches');
    }

    /**
     * Restaure la table `snapshot_indicateur_recherches` en cas de rollback.
     */
    public function down(): void
    {
        if (Schema::hasTable('snapshot_indicateur_recherches')) {
            return;
        }

        Schema::create('snapshot_indicateur_recherches', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 160)->unique();
            $table->string('code_indicateur', 20)->index();
            $table->string('widget_reference', 120)->index();
            $table->string('periode_label', 120);
            $table->dateTime('date_capture')->index();
            $table->string('valeur_calculee', 100)->nullable();
            $table->json('donnees_detail_json')->nullable();
            $table->unsignedInteger('taille_echantillon')->nullable();
            $table->text('regle_appliquee');
            $table->string('etat_donnee', 40);
            $table->foreignId('annee_formation_id')->nullable()->constrained('annee_formations')->nullOnDelete();
            $table->foreignId('filiere_id')->nullable()->constrained('filieres')->nullOnDelete();
            $table->foreignId('groupe_id')->nullable()->constrained('groupes')->nullOnDelete();
            $table->foreignId('projet_id')->nullable()->constrained('projets')->nullOnDelete();
            $table->timestamps();

            $table->index(['code_indicateur', 'date_capture'], 'snap_ind_code_date_idx');
        });
    }
};
