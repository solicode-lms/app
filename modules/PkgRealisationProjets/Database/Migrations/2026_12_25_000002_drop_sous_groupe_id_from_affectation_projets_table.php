<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('affectation_projets')) {
            return;
        }

        if (Schema::hasColumn('affectation_projets', 'sous_groupe_id')) {
            $hasForeign = collect(Schema::getForeignKeys('affectation_projets'))
                ->contains(static fn (array $fk): bool => in_array('sous_groupe_id', $fk['columns'] ?? [], true));

            Schema::table('affectation_projets', function (Blueprint $table) use ($hasForeign): void {
                if ($hasForeign) {
                    $table->dropForeign(['sous_groupe_id']);
                }
                $table->dropColumn('sous_groupe_id');
            });
        }

        $nullGroupeCount = DB::table('affectation_projets')->whereNull('groupe_id')->count();
        if ($nullGroupeCount > 0) {
            throw new \RuntimeException(
                "Impossible de passer affectation_projets.groupe_id en NOT NULL : {$nullGroupeCount} ligne(s) ont groupe_id NULL."
            );
        }

        Schema::table('affectation_projets', function (Blueprint $table): void {
            $table->unsignedBigInteger('groupe_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('affectation_projets')) {
            return;
        }

        Schema::table('affectation_projets', function (Blueprint $table): void {
            $table->unsignedBigInteger('groupe_id')->nullable()->change();

            if (!Schema::hasColumn('affectation_projets', 'sous_groupe_id')) {
                $table->foreignId('sous_groupe_id')
                    ->nullable()
                    ->after('groupe_id')
                    ->constrained('sous_groupes')
                    ->nullOnDelete();
            }
        });
    }
};
