<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('reponse_qcms', function (Blueprint $table) {
            $table->dropForeign('reponse_qcms_question_id_foreign');
            $table->foreign('question_id', 'reponse_qcms_question_id_foreign')
                ->references('id')
                ->on('questions')
                ->onDelete('restrict');
        });

        Schema::table('proposition_reponse_reponse_qcm', function (Blueprint $table) {
            $table->dropForeign('prrq_proposition_reponse_fk');
            $table->foreign('proposition_reponse_id', 'prrq_proposition_reponse_fk')
                ->references('id')
                ->on('proposition_reponses')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('proposition_reponse_reponse_qcm', function (Blueprint $table) {
            $table->dropForeign('prrq_proposition_reponse_fk');
            $table->foreign('proposition_reponse_id', 'prrq_proposition_reponse_fk')
                ->references('id')
                ->on('proposition_reponses')
                ->onDelete('cascade');
        });

        Schema::table('reponse_qcms', function (Blueprint $table) {
            $table->dropForeign('reponse_qcms_question_id_foreign');
            $table->foreign('question_id', 'reponse_qcms_question_id_foreign')
                ->references('id')
                ->on('questions')
                ->onDelete('cascade');
        });
    }
};
