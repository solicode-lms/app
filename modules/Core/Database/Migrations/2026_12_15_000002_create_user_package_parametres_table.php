<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_package_parametres')) {
            Schema::create('user_package_parametres', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('package', 100);
                $table->json('parametres')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'package'], 'user_package_parametres_user_pkg_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_package_parametres');
    }
};
