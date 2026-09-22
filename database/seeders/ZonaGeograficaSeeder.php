<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ZonaGeograficaSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Departamentos, provincias y distritos oficiales del Perú (INEI - UBIGEO).
     *
     * Los códigos se construyen concatenando los códigos UBIGEO estándar (2 dígitos por
     * nivel), así quedan únicos globalmente: departamento "01", provincia "0101",
     * distrito "010101".
     *
     * Fuente de los datos: https://github.com/joseluisq/ubigeos-peru
     */
    public function run(): void
    {
        $ruta = database_path('seeders/data');

        $departamentosJson = json_decode(file_get_contents($ruta.'/departamentos.json'), true);
        $provinciasJson = json_decode(file_get_contents($ruta.'/provincias.json'), true);
        $distritosJson = json_decode(file_get_contents($ruta.'/distritos.json'), true);

        $ahora = now();

        // ---------- Departamentos ----------
        $codigoDepartamentoPorIdUbigeo = [];
        $filasDepartamentos = [];

        foreach ($departamentosJson as $departamento) {
            $codigo = str_pad($departamento['codigo_ubigeo'], 2, '0', STR_PAD_LEFT);
            $codigoDepartamentoPorIdUbigeo[$departamento['id_ubigeo']] = $codigo;

            $filasDepartamentos[] = [
                'nombre' => $departamento['nombre_ubigeo'],
                'codigo' => $codigo,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        }

        // Caso especial: en la fuente, "Callao" aparece anidado como provincia de Lima
        // con un código que choca con la provincia "Lima" (ambos "01"). El Callao es en
        // realidad su propia región en el UBIGEO oficial (código "07"), así que se separa
        // aquí como departamento propio antes de insertar.
        $filasDepartamentos[] = [
            'nombre' => 'Callao',
            'codigo' => '07',
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ];

        DB::table('departamentos')->upsert($filasDepartamentos, ['codigo'], ['nombre', 'updated_at']);

        $idDepartamentoPorCodigo = DB::table('departamentos')->pluck('id', 'codigo');

        // ---------- Provincias ----------
        $codigoProvinciaPorIdUbigeo = [];
        $filasProvincias = [];

        foreach ($provinciasJson as $idDepartamentoUbigeo => $provincias) {
            $codigoDepartamento = $codigoDepartamentoPorIdUbigeo[$idDepartamentoUbigeo] ?? null;

            if ($codigoDepartamento === null) {
                continue;
            }

            foreach ($provincias as $provincia) {
                $esCallao = $provincia['nombre_ubigeo'] === 'Callao';
                $codigoDepartamentoProvincia = $esCallao ? '07' : $codigoDepartamento;
                $codigoProvinciaLocal = $esCallao ? '01' : str_pad($provincia['codigo_ubigeo'], 2, '0', STR_PAD_LEFT);
                $codigoCompleto = $codigoDepartamentoProvincia.$codigoProvinciaLocal;
                $codigoProvinciaPorIdUbigeo[$provincia['id_ubigeo']] = $codigoCompleto;

                $filasProvincias[] = [
                    'departamento_id' => $idDepartamentoPorCodigo[$codigoDepartamentoProvincia],
                    'nombre' => $provincia['nombre_ubigeo'],
                    'codigo' => $codigoCompleto,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            }
        }

        foreach (array_chunk($filasProvincias, 500) as $lote) {
            DB::table('provincias')->upsert($lote, ['codigo'], ['nombre', 'departamento_id', 'updated_at']);
        }

        $idProvinciaPorCodigo = DB::table('provincias')->pluck('id', 'codigo');

        // ---------- Distritos ----------
        $filasDistritos = [];

        foreach ($distritosJson as $idProvinciaUbigeo => $distritos) {
            $codigoProvincia = $codigoProvinciaPorIdUbigeo[$idProvinciaUbigeo] ?? null;

            if ($codigoProvincia === null || ! isset($idProvinciaPorCodigo[$codigoProvincia])) {
                continue;
            }

            $idProvincia = $idProvinciaPorCodigo[$codigoProvincia];
            $idDepartamento = $idDepartamentoPorCodigo[substr($codigoProvincia, 0, 2)];

            foreach ($distritos as $distrito) {
                $codigoCompleto = $codigoProvincia.str_pad($distrito['codigo_ubigeo'], 2, '0', STR_PAD_LEFT);

                $filasDistritos[] = [
                    'departamento_id' => $idDepartamento,
                    'provincia_id' => $idProvincia,
                    'nombre' => $distrito['nombre_ubigeo'],
                    'codigo' => $codigoCompleto,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            }
        }

        foreach (array_chunk($filasDistritos, 500) as $lote) {
            DB::table('distritos')->upsert($lote, ['codigo'], ['nombre', 'departamento_id', 'provincia_id', 'updated_at']);
        }
    }
}
