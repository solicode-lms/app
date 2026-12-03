<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('presence_tache_absences', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('presence_id')->constrained('presences')->onDelete('cascade');
            $table->foreignId('realisation_tache_id')->constrained('realisation_taches')->onDelete('cascade');
            $table->foreignId('ancien_etat_realisation_tache_id')->constrained('etat_realisation_taches')->onDelete('restrict');
            $table->timestamps();

            $table->unique(['presence_id', 'realisation_tache_id'], 'uq_presence_tache_absence');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presence_tache_absences');
    }
};
