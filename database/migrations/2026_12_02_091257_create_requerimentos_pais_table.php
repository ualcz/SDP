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
        Schema::create('requerimentosPais', function (Blueprint $table) {
            $table->id();
            $table->string('nome_responsavel');
            $table->string('vinculo');
            $table->string('email_responsavel');
            $table->string('telefone_responsavel');
            $table->string('nome_aluno');
            $table->string('turma_aluno');
            $table->string('email_aluno');
            $table->date('data_recebimento');
            $table->string('setor_destino');
            $table->string('objeto_requerimento');
            $table->text('observacao')->nullable();
            $table->string('email_pdf')->nullable();
            $table->string('anexo_pdf')->nullable();
            $table->timestamps();
        });

        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('requerimentosPais');
    }
};
