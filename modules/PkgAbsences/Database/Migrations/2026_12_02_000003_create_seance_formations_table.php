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
        Schema::create('seance_formations', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('seance_planning_id')->constrained('seance_plannings')->onDelete('cascade');
            $table->date('date_seance');
            $table->longText('remarque')->nullable();
            $table->boolean('est_cloturee')->default(false);
            $table->timestamps();

            $table->unique(['seance_planning_id', 'date_seance'], 'uq_seance_planning_date');
            $table->index(['date_seance']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seance_formations');
    }
};
