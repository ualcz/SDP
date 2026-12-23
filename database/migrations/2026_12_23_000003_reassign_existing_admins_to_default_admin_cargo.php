<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $cargoId = DB::table('cargos')
            ->whereRaw('LOWER(TRIM(nome)) = ?', ['admin'])
            ->value('id');

        if (!$cargoId) {
            throw new RuntimeException('O cargo padrão Admin não existe.');
        }

        DB::table('cargos')
            ->where('id', $cargoId)
            ->update([
                'is_admin' => true,
                'updated_at' => now(),
            ]);

        DB::table('usuarios')
            ->whereRaw('LOWER(TRIM(role)) = ?', ['admin'])
            ->update(['cargo_id' => $cargoId]);
    }

    public function down(): void
    {
    }
};
