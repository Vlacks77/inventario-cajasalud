<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('ingresos')
            ->where('id', 21)
            ->orWhere('numero_nota', 'RMB-21')
            ->update([
                'numero_nota'       => 'N.º 528-RMB',
                'correlativo_anual' => 528,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('ingresos')
            ->where('id', 21)
            ->where('numero_nota', 'N.º 528-RMB')
            ->update([
                'numero_nota'       => 'RMB-21',
                'correlativo_anual' => null,
            ]);
    }
};
