<?php

namespace Modules\PkgCreationProjet\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('label_realisation_tache');
        Schema::dropIfExists('label_tache');
        Schema::dropIfExists('label_projets');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
