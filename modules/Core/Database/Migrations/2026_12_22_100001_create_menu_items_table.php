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
        if (!Schema::hasTable('menu_items')) {
            Schema::create('menu_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
                $table->foreignId('sys_module_id')->nullable()->constrained('sys_modules')->nullOnDelete();
                $table->string('label');
                $table->string('icon')->default('fas fa-circle');
                $table->string('route_name')->nullable();
                $table->json('route_params')->nullable();
                $table->string('url_pattern')->nullable();
                $table->string('permission_name')->nullable();
                $table->integer('ordre')->default(100);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_custom')->default(false);
                $table->string('reference')->unique();
                $table->timestamps();

                $table->index(['role_id', 'is_active', 'ordre']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
