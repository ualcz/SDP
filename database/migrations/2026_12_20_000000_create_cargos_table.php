<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->string('descricao')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->json('permissoes')->nullable();
            $table->timestamps();
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->foreignId('cargo_id')->nullable()->after('role')->constrained('cargos')->nullOnDelete();
        });

        DB::table('cargos')->insert([
            'nome' => 'Admin',
            'descricao' => 'Administrador com acesso total ao sistema.',
            'is_admin' => true,
            'permissoes' => json_encode([
                'editar_setores',
                'criar_objeto_requerimento',
                'visualizar_requerimento_outro_setor',
                'atender_chamados',
                'atribuir_servidores_setor',
                'gerenciar_cargos',
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropForeign(['cargo_id']);
            $table->dropColumn('cargo_id');
        });

        Schema::dropIfExists('cargos');
    }
};
