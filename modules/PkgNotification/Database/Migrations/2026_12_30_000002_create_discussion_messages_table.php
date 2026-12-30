<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('discussion_messages')) {
            Schema::create('discussion_messages', function (Blueprint $table) {
                $table->id();
                $table->string('reference')->unique();
                $table->foreignId('discussion_id')
                    ->constrained('discussions')
                    ->onDelete('cascade');
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->onDelete('cascade');
                $table->text('contenu');
                $table->timestamps();

                $table->index(['discussion_id', 'created_at'], 'discussion_messages_thread_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('discussion_messages');
    }
};
