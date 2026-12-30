<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('workflow_validation_sessions')) {
            Schema::create('workflow_validation_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('reference')->unique();
                $table->string('code', 30)->unique();
                $table->string('titre');
                $table->integer('ordre')->default(1)->index();
                $table->string('cible', 20)->default('chapitre');
                $table->string('roles_autorises')->default('admin-formateur');
                $table->boolean('is_obligatoire_affectation')->default(false);
                $table->string('statut_proposition', 30)->default('active')->index();
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('propose_par_user_id')
                    ->nullable()
                    ->constrained('users')
                    ->onDelete('set null');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        $now = now();
        $defaultSteps = [
            [
                'reference' => 'WVS-V1',
                'code' => 'V1',
                'titre' => 'Validation 1 — Session et tutoriels existent',
                'ordre' => 1,
                'cible' => 'session',
                'roles_autorises' => 'admin-formateur,admin,root',
                'is_obligatoire_affectation' => true,
                'statut_proposition' => 'active',
                'is_active' => true,
                'description' => 'Validation globale de la session par Admin-Formateur. Niveau minimal obligatoire pour affecter la session.',
            ],
            [
                'reference' => 'WVS-V2',
                'code' => 'V2',
                'titre' => 'Validation 2 — Relecture des tutoriels',
                'ordre' => 2,
                'cible' => 'chapitre',
                'roles_autorises' => 'admin-formateur,admin,root',
                'is_obligatoire_affectation' => false,
                'statut_proposition' => 'active',
                'is_active' => true,
                'description' => 'Validation de lecture réalisée tuto par tuto (Chapitre) par Admin-Formateur.',
            ],
            [
                'reference' => 'WVS-V3',
                'code' => 'V3',
                'titre' => 'Validation 3 — Réalisation manuelle des tutoriels',
                'ordre' => 3,
                'cible' => 'chapitre',
                'roles_autorises' => 'formateur,admin-formateur,admin,root',
                'is_obligatoire_affectation' => false,
                'statut_proposition' => 'active',
                'is_active' => true,
                'description' => 'Réalisation manuelle tuto par tuto (Chapitre) par un ou plusieurs formateurs.',
            ],
        ];

        foreach ($defaultSteps as $step) {
            DB::table('workflow_validation_sessions')->updateOrInsert(
                ['code' => $step['code']],
                array_merge($step, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_validation_sessions');
    }
};
