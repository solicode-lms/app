<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('widgets')) {
            return;
        }

        Schema::table('widgets', function (Blueprint $table) {
            if (!Schema::hasColumn('widgets', 'type')) {
                $table->string('type', 50)->default('card')->after('label');
            }
            if (!Schema::hasColumn('widgets', 'section')) {
                $table->string('section', 80)->nullable()->after('type');
            }
            if (!Schema::hasColumn('widgets', 'is_default_visible')) {
                $table->boolean('is_default_visible')->default(true)->after('section');
            }
        });

        $this->backfillEnumColumns();

        // Rendre model_id optionnel pour les widgets créés en PHP sans couplage SysModel
        if (Schema::hasColumn('widgets', 'model_id')) {
            $this->dropForeignKeyIfExists('widgets', 'model_id');
            Schema::table('widgets', function (Blueprint $table) {
                $table->unsignedBigInteger('model_id')->nullable()->change();
                $table->foreign('model_id')->references('id')->on('sys_models')->nullOnDelete();
            });
        }

        // Supprimer les colonnes liées à l'ancien moteur générique
        foreach (['type_id', 'operation_id', 'section_widget_id'] as $fkColumn) {
            if (Schema::hasColumn('widgets', $fkColumn)) {
                $this->dropForeignKeyIfExists('widgets', $fkColumn);
                Schema::table('widgets', function (Blueprint $table) use ($fkColumn) {
                    $table->dropColumn($fkColumn);
                });
            }
        }

        if (Schema::hasColumn('widgets', 'parameters')) {
            Schema::table('widgets', function (Blueprint $table) {
                $table->dropColumn('parameters');
            });
        }

        Schema::dropIfExists('widget_operations');
        Schema::dropIfExists('widget_types');
        Schema::dropIfExists('section_widgets');
    }

    public function down(): void
    {
        if (!Schema::hasTable('widget_types')) {
            Schema::create('widget_types', function (Blueprint $table) {
                $table->id();
                $table->string('type');
                $table->longText('description')->nullable();
                $table->string('reference')->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('widget_operations')) {
            Schema::create('widget_operations', function (Blueprint $table) {
                $table->id();
                $table->string('operation');
                $table->longText('description')->nullable();
                $table->string('reference')->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('section_widgets')) {
            Schema::create('section_widgets', function (Blueprint $table) {
                $table->id();
                $table->integer('ordre')->default(0);
                $table->string('icone');
                $table->string('titre');
                $table->string('sous_titre')->nullable();
                $table->foreignId('sys_color_id')->constrained('sys_colors');
                $table->string('reference')->unique();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('widgets')) {
            Schema::table('widgets', function (Blueprint $table) {
                if (!Schema::hasColumn('widgets', 'type_id')) {
                    $table->foreignId('type_id')->nullable()->constrained('widget_types')->nullOnDelete();
                }
                if (!Schema::hasColumn('widgets', 'operation_id')) {
                    $table->foreignId('operation_id')->nullable()->constrained('widget_operations')->nullOnDelete();
                }
                if (!Schema::hasColumn('widgets', 'section_widget_id')) {
                    $table->foreignId('section_widget_id')->nullable()->constrained('section_widgets')->nullOnDelete();
                }
                if (!Schema::hasColumn('widgets', 'parameters')) {
                    $table->json('parameters')->nullable();
                }
                foreach (['type', 'section', 'is_default_visible'] as $col) {
                    if (Schema::hasColumn('widgets', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }

    private function backfillEnumColumns(): void
    {
        if (Schema::hasTable('widget_types') && Schema::hasColumn('widgets', 'type_id')) {
            $types = DB::table('widget_types')->pluck('type', 'id');
            foreach ($types as $typeId => $typeValue) {
                DB::table('widgets')
                    ->where('type_id', $typeId)
                    ->update(['type' => (string) $typeValue]);
            }
        }

        if (Schema::hasTable('section_widgets') && Schema::hasColumn('widgets', 'section_widget_id')) {
            $sections = DB::table('section_widgets')->pluck('reference', 'id');
            foreach ($sections as $sectionId => $reference) {
                $mapped = match ((string) $reference) {
                    'Suivi des Projets et Tâches' => 'suivi_taches',
                    'Progression des Compétences' => 'progression',
                    'Auto-Formation' => 'auto_formation',
                    'Notifications et Feedback' => 'notifications',
                    'Planning et Deadlines' => 'planning',
                    'Résumé Global / KPI Personnel' => 'kpi',
                    default => null,
                };
                if ($mapped !== null) {
                    DB::table('widgets')
                        ->where('section_widget_id', $sectionId)
                        ->update(['section' => $mapped]);
                }
            }
        }
    }

    private function dropForeignKeyIfExists(string $table, string $column): void
    {
        foreach (Schema::getForeignKeys($table) as $fk) {
            if (in_array($column, $fk['columns'] ?? [], true) && !empty($fk['name'])) {
                Schema::table($table, function (Blueprint $blueprint) use ($fk) {
                    $blueprint->dropForeign($fk['name']);
                });
            }
        }
    }
};
