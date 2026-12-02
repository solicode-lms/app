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
        Schema::create('seance_plannings', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('emploi_temps_id')->constrained('emploi_temps')->onDelete('cascade');
            $table->foreignId('groupe_id')->constrained('groupes')->onDelete('cascade');
            $table->unsignedTinyInteger('jour_semaine'); // 1=Lundi .. 7=Dimanche
            $table->string('code_seance', 20); // S1, S2, S3
            $table->boolean('est_confirmee')->default(false);
            $table->longText('remarque')->nullable();
            $table->timestamps();

            $table->unique(['emploi_temps_id', 'jour_semaine', 'code_seance', 'groupe_id'], 'uq_planning_et_jour_code_groupe');
            $table->index(['groupe_id', 'jour_semaine', 'code_seance']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seance_plannings');
    }
};
