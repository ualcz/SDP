<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $cargoId = DB::table('cargos')->where('nome', 'Admin')->value('id');

        if (!$cargoId) {
            throw new RuntimeException('O cargo padrão Admin não existe.');
        }

        DB::table('usuarios')
            ->where('role', 'admin')
            ->whereNull('cargo_id')
            ->update(['cargo_id' => $cargoId]);
    }

    public function down(): void
    {
    }
};
