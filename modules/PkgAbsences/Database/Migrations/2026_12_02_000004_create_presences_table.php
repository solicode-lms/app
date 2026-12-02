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
        Schema::create('presences', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('seance_formation_id')->constrained('seance_formations')->onDelete('cascade');
            $table->foreignId('apprenant_id')->constrained('apprenants')->onDelete('cascade');
            $table->timestamp('confirme_apprenant_at')->nullable();
            $table->boolean('est_present')->nullable(); // null = En attente / À vérifier, true = Présent, false = Absent
            $table->longText('remarque')->nullable();
            $table->timestamps();

            $table->unique(['seance_formation_id', 'apprenant_id'], 'uq_presence_seance_apprenant');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presences');
    }
};
