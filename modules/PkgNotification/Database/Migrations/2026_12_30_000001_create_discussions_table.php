<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('discussions')) {
            Schema::create('discussions', function (Blueprint $table) {
                $table->id();
                $table->string('reference')->unique();
                $table->string('discussable_type');
                $table->unsignedBigInteger('discussable_id');
                $table->string('context_type')->nullable();
                $table->unsignedBigInteger('context_id')->nullable();
                $table->string('aspect', 50)->default('general')->index();
                $table->string('titre');
                $table->string('statut', 40)->default('ouverte')->index();
                $table->timestamp('reunion_demandee_at')->nullable();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->onDelete('cascade');
                $table->timestamps();

                $table->index(['discussable_type', 'discussable_id'], 'discussions_discussable_idx');
                $table->index(['context_type', 'context_id'], 'discussions_context_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('discussions');
    }
};
