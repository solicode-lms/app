<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('session_validations')) {
            Schema::create('session_validations', function (Blueprint $table) {
                $table->id();
                $table->string('reference')->unique();
                $table->foreignId('session_formation_id')
                    ->constrained('session_formations')
                    ->onDelete('cascade');
                $table->foreignId('workflow_validation_session_id')
                    ->constrained('workflow_validation_sessions')
                    ->onDelete('restrict');
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->onDelete('cascade');
                $table->text('remarques')->nullable();
                $table->timestamp('validated_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['session_formation_id', 'workflow_validation_session_id', 'user_id'],
                    'sess_val_unique'
                );
            });
        }

        // Rétrocompatibilité legacy : marquer V1 validée pour les sessions déjà liées à au moins un projet existant
        if (
            Schema::hasTable('workflow_validation_sessions')
            && Schema::hasTable('projets')
            && Schema::hasTable('users')
        ) {
            $v1Id = DB::table('workflow_validation_sessions')
                ->where('code', 'V1')
                ->value('id');

            $fallbackUserId = DB::table('users')->orderBy('id')->value('id');

            if ($v1Id && $fallbackUserId) {
                $sessionIds = DB::table('projets')
                    ->whereNotNull('session_formation_id')
                    ->distinct()
                    ->pluck('session_formation_id');

                $now = now();
                foreach ($sessionIds as $sessionId) {
                    DB::table('session_validations')->insertOrIgnore([
                        'reference' => 'SV-LEGACY-V1-' . $sessionId,
                        'session_formation_id' => $sessionId,
                        'workflow_validation_session_id' => $v1Id,
                        'user_id' => $fallbackUserId,
                        'remarques' => 'Initialisation automatique (session déjà liée à un projet existant).',
                        'validated_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('session_validations');
    }
};
