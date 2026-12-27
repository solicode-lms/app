<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supprime les 6 anciennes tables MySQL Gapp remplacées par l'architecture 100 % YAML-First (`gapp/`).
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        try {
            Schema::dropIfExists('e_metadata');
            Schema::dropIfExists('e_data_fields');
            Schema::dropIfExists('e_relationships');
            Schema::dropIfExists('e_models');
            Schema::dropIfExists('e_packages');
            Schema::dropIfExists('e_metadata_definitions');
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        // Architecture YAML-First irréversible (données archivées dans _archive/db_schemas/ et migrées dans gapp/)
    }
};
