<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('chapitre_validations')) {
            Schema::create('chapitre_validations', function (Blueprint $table) {
                $table->id();
                $table->string('reference')->unique();
                $table->foreignId('chapitre_id')
                    ->constrained('chapitres')
                    ->onDelete('cascade');
                $table->foreignId('workflow_validation_session_id')
                    ->constrained('workflow_validation_sessions')
                    ->onDelete('restrict');
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->onDelete('cascade');
                $table->foreignId('formateur_id')
                    ->nullable()
                    ->constrained('formateurs')
                    ->onDelete('set null');
                $table->text('remarques')->nullable();
                $table->timestamp('validated_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['chapitre_id', 'workflow_validation_session_id', 'user_id'],
                    'chap_val_unique'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chapitre_validations');
    }
};
