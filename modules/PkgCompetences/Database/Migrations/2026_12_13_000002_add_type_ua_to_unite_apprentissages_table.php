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
        Schema::table('unite_apprentissages', function (Blueprint $table) {
            $table->string('type_ua', 50)->default('ua-tuto')->after('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('unite_apprentissages', function (Blueprint $table) {
            $table->dropColumn('type_ua');
        });
    }
};
