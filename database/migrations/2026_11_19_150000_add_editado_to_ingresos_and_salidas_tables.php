<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ingresos', 'editado')) {
            Schema::table('ingresos', function (Blueprint $table) {
                $table->boolean('editado')->default(false)->after('observacion');
            });
        }

        if (!Schema::hasColumn('salidas', 'editado')) {
            Schema::table('salidas', function (Blueprint $table) {
                $table->boolean('editado')->default(false)->after('observaciones');
            });
        }

        // Marcar registros históricos que ya fueron editados previamente
        DB::table('ingresos')
            ->where('observacion', 'like', '%Modificado el%')
            ->update(['editado' => true]);

        DB::table('salidas')
            ->where('observaciones', 'like', '%Modificado el%')
            ->update(['editado' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('ingresos', 'editado')) {
            Schema::table('ingresos', function (Blueprint $table) {
                $table->dropColumn('editado');
            });
        }

        if (Schema::hasColumn('salidas', 'editado')) {
            Schema::table('salidas', function (Blueprint $table) {
                $table->dropColumn('editado');
            });
        }
    }
};
