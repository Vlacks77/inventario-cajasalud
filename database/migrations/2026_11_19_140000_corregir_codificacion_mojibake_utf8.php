<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function fixMojibake(?string $str): ?string
    {
        if ($str === null || $str === '') {
            return $str;
        }

        // Verifica si contiene secuencias multibyte típicas de mojibake (doble codificación UTF-8)
        if (!preg_match('/[\xC2\xC3\xC5\xE2]/', $str)) {
            return $str;
        }

        $candidate = @mb_convert_encoding($str, 'Windows-1252', 'UTF-8');
        if ($candidate !== false && $candidate !== $str && mb_check_encoding($candidate, 'UTF-8')) {
            return $candidate;
        }

        return $str;
    }

    public function up(): void
    {
        $tables = [
            'medicamentos' => [
                'nombre',
                'forma_farmaceutica',
                'concentracion',
                'presentacion',
                'grupo_producto',
                'accion_terapeutica',
                'unidad_presentacion',
            ],
            'ingresos' => [
                'numero_nota',
                'numero_remision',
                'numero_factura',
                'almacen',
                'recibido_por',
                'observacion',
            ],
            'salidas' => [
                'almacen_origen',
                'solicitado_por',
                'entregado_a',
                'observaciones',
            ],
            'proveedores' => [
                'nombre',
                'contacto',
                'direccion',
                'observaciones',
            ],
            'establecimientos' => [
                'nombre',
                'tipo',
                'direccion',
            ],
            'lotes' => [
                'codigo_lote',
                'observaciones',
            ],
            'solicitantes' => [
                'nombre',
            ],
            'users' => [
                'name',
            ],
            'detalles_cierre_mensual' => [
                'descripcion',
                'forma_farmaceutica',
                'grupo_producto',
            ],
        ];

        foreach ($tables as $table => $columns) {
            if (!DB::getSchemaBuilder()->hasTable($table)) {
                continue;
            }

            $rows = DB::table($table)->get();
            foreach ($rows as $row) {
                $updates = [];
                foreach ($columns as $col) {
                    if (!isset($row->$col)) {
                        continue;
                    }
                    $original = $row->$col;
                    $cleaned = $this->fixMojibake($original);
                    if ($cleaned !== $original) {
                        $updates[$col] = $cleaned;
                    }
                }

                if (!empty($updates)) {
                    DB::table($table)->where('id', $row->id)->update($updates);
                }
            }
        }
    }

    public function down(): void
    {
        // La limpieza de mojibake restaura los caracteres correctos; no requiere reversión.
    }
};
