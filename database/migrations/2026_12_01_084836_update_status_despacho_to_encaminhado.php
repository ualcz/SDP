<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('requerimentos')
            ->where('status', 'Despacho')
            ->update(['status' => 'Encaminhado']);
    }

    public function down(): void
    {
        DB::table('requerimentos')
            ->where('status', 'Encaminhado')
            ->update(['status' => 'Despacho']);
    }
};
