<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CARGO_NOME = 'Responsável de setor';

    public function up(): void
    {
        $cargoId = DB::table('cargos')->where('nome', self::CARGO_NOME)->value('id');

        if (!$cargoId) {
            $cargoId = DB::table('cargos')->insertGetId([
                'nome' => self::CARGO_NOME,
                'descricao' => 'Cargo padrão para responsáveis já vinculados a setores.',
                'is_admin' => false,
                'permissoes' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('usuarios')
            ->whereNull('cargo_id')
            ->whereRaw('LOWER(TRIM(role)) != ?', ['aluno'])
            ->whereIn('id', DB::table('setor_responsavel')->select('usuario_id'))
            ->update(['cargo_id' => $cargoId]);
    }

    public function down(): void
    {
        $cargoId = DB::table('cargos')->where('nome', self::CARGO_NOME)->value('id');

        if ($cargoId) {
            DB::table('usuarios')
                ->where('cargo_id', $cargoId)
                ->update(['cargo_id' => null]);

            DB::table('cargos')->where('id', $cargoId)->delete();
        }
    }
};
