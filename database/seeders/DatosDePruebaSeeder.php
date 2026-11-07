<?php

namespace Database\Seeders;

use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Funcion;
use App\Models\Personal;
use App\Models\Turno;
use App\Models\Vacacion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Datos de prueba realistas para el módulo de personal (10 personas de una cuadrilla de recolección).
 *
 * Se puede ejecutar varias veces sin duplicar nada: cada registro se identifica por su DNI, o por
 * persona + fecha / año. Los contratos eventuales duran el mes actual, para que las asistencias
 * recientes siempre caigan dentro de un contrato vigente.
 *
 * Uso: php artisan db:seed --class=DatosDePruebaSeeder
 */
class DatosDePruebaSeeder extends Seeder
{
    private const MES_ACTUAL = 'mes-actual';

    /**
     * @var array<string, string>
     */
    private const FUNCIONES_PERSONALIZADAS = [
        'Supervisor' => 'Supervisa las cuadrillas y el cumplimiento de las rutas.',
        'Barrendero' => 'Limpieza y barrido de calles y espacios públicos.',
    ];

    /**
     * Nombres, apellidos, DNI (ficticios, serie 7000000x), nacimiento, función, licencia [clase, categoría],
     * tipo de contrato, inicio, término y dirección.
     *
     * @var list<array<int, mixed>>
     */
    private const PERSONAL = [
        ['Juan Carlos', 'Quispe', 'Mamani', '70000001', '1984-03-15', 'Conductor', ['A', 'IIIb'], 'nombrado', '2015-03-01', null, 'Av. Augusto B. Leguía 450, José Leonardo Ortiz'],
        ['Luis Alberto', 'Chávez', 'Rojas', '70000002', '1979-11-02', 'Conductor', ['A', 'IIIc'], 'permanente', '2018-01-15', null, 'Jr. San Martín 215, José Leonardo Ortiz'],
        ['Segundo Manuel', 'Huamán', 'Fernández', '70000003', '1988-07-21', 'Conductor', ['A', 'IIIb'], 'permanente', '2020-06-01', null, 'Calle Los Pinos 128, José Leonardo Ortiz'],
        ['Wilmer Edgar', 'Condori', 'Vásquez', '70000004', '1992-01-30', 'Conductor', ['B', 'IIc'], 'eventual', self::MES_ACTUAL, self::MES_ACTUAL, 'Av. Chiclayo 87, José Leonardo Ortiz'],
        ['Rosa Elena', 'Flores', 'Ramírez', '70000005', '1990-05-09', 'Ayudante', null, 'permanente', '2021-02-01', null, 'Jr. Bolognesi 340, José Leonardo Ortiz'],
        ['José Antonio', 'Díaz', 'Salazar', '70000006', '1995-08-14', 'Ayudante', null, 'eventual', self::MES_ACTUAL, self::MES_ACTUAL, 'Pasaje Las Flores 22, José Leonardo Ortiz'],
        ['Carlos Enrique', 'Mendoza', 'Paredes', '70000007', '1987-12-03', 'Ayudante', null, 'eventual', self::MES_ACTUAL, self::MES_ACTUAL, 'Av. Perú 1020, José Leonardo Ortiz'],
        ['Miriam Yesenia', 'Sánchez', 'Cabrera', '70000008', '1993-10-27', 'Ayudante', null, 'nombrado', '2012-05-01', null, 'Calle Real 76, José Leonardo Ortiz'],
        ['Pedro Pablo', 'Ramos', 'Alarcón', '70000009', '1975-04-18', 'Supervisor', null, 'permanente', '2016-09-01', null, 'Jr. Elías Aguirre 560, José Leonardo Ortiz'],
        ['Elena Marleni', 'Gonzales', 'Bustamante', '70000010', '1982-06-06', 'Barrendero', null, 'eventual', self::MES_ACTUAL, self::MES_ACTUAL, 'Av. Sáenz Peña 301, José Leonardo Ortiz'],
        ['Víctor Hugo', 'Paredes', 'Silva', '70000011', '1983-09-12', 'Conductor', ['A', 'IIIb'], 'permanente', '2019-04-01', null, 'Av. Mesones Muro 140, José Leonardo Ortiz'],
        ['Raúl Ernesto', 'Castillo', 'Mori', '70000012', '1986-02-25', 'Conductor', ['A', 'IIIc'], 'nombrado', '2014-07-01', null, 'Jr. Grau 455, José Leonardo Ortiz'],
        ['Jhonny Alexander', 'Torres', 'Guevara', '70000013', '1991-12-08', 'Conductor', ['B', 'IIc'], 'eventual', self::MES_ACTUAL, self::MES_ACTUAL, 'Calle Junín 92, José Leonardo Ortiz'],
        ['María Isabel', 'Vargas', 'Linares', '70000014', '1994-03-19', 'Ayudante', null, 'permanente', '2022-01-10', null, 'Jr. Tacna 310, José Leonardo Ortiz'],
        ['Jorge Luis', 'Santamaría', 'Cruz', '70000015', '1989-06-30', 'Ayudante', null, 'eventual', self::MES_ACTUAL, self::MES_ACTUAL, 'Av. Venezuela 640, José Leonardo Ortiz'],
        ['Ana Lucía', 'Benites', 'Ortiz', '70000016', '1996-11-11', 'Ayudante', null, 'eventual', self::MES_ACTUAL, self::MES_ACTUAL, 'Pasaje Santa Rosa 15, José Leonardo Ortiz'],
        ['Fernando José', 'Rivas', 'Montenegro', '70000017', '1985-01-22', 'Ayudante', null, 'nombrado', '2013-03-01', null, 'Calle Progreso 233, José Leonardo Ortiz'],
        ['Karina Beatriz', 'Delgado', 'Inga', '70000018', '1997-07-05', 'Ayudante', null, 'eventual', self::MES_ACTUAL, self::MES_ACTUAL, 'Jr. Ayacucho 118, José Leonardo Ortiz'],
        ['Óscar Daniel', 'Rojas', 'Tello', '70000019', '1990-09-17', 'Ayudante', null, 'permanente', '2020-10-01', null, 'Av. Kennedy 905, José Leonardo Ortiz'],
        ['Héctor Raúl', 'Linares', 'Campos', '70000020', '1978-05-28', 'Supervisor', null, 'nombrado', '2010-02-01', null, 'Calle Lima 402, José Leonardo Ortiz'],
        ['Patricia Noemí', 'Cieza', 'Ruiz', '70000021', '1981-08-16', 'Supervisor', null, 'permanente', '2017-05-01', null, 'Jr. Arica 77, José Leonardo Ortiz'],
        ['Teodoro', 'Chumpitaz', 'Vera', '70000022', '1970-10-03', 'Barrendero', null, 'permanente', '2016-01-04', null, 'Calle Unión 260, José Leonardo Ortiz'],
        ['Gladys Maribel', 'Llontop', 'Sandoval', '70000023', '1977-02-14', 'Barrendero', null, 'eventual', self::MES_ACTUAL, self::MES_ACTUAL, 'Pasaje Los Olivos 9, José Leonardo Ortiz'],
        ['Santos Julián', 'Efio', 'Nizama', '70000024', '1980-04-09', 'Barrendero', null, 'nombrado', '2011-08-01', null, 'Av. Bolívar 515, José Leonardo Ortiz'],
    ];

    /**
     * Vacaciones: DNI, año respecto al actual (0 = este año, -1 = el anterior), mes-día de inicio y días.
     * Solo personal nombrado o permanente; el periodo cae dentro de su contrato y no pasa de 30 días.
     *
     * @var list<array{0: string, 1: int, 2: string, 3: int}>
     */
    private const VACACIONES = [
        ['70000001', -1, '01-06', 30],
        ['70000001', 0, '02-02', 10],
        ['70000002', 0, '03-02', 30],
        ['70000003', 0, '02-16', 15],
        ['70000008', 0, '04-06', 20],
        ['70000009', 0, '05-04', 5],
    ];

    public function run(): void
    {
        $this->call([FuncionSeeder::class, TurnoSeeder::class]);

        $funciones = $this->crearFunciones();

        foreach (self::PERSONAL as $indice => $fila) {
            [$nombres, $paterno, $materno, $dni, $nacimiento, $funcion, $licencia, $tipo, $inicio, $termino, $direccion] = $fila;

            $persona = Personal::updateOrCreate(['dni' => $dni], [
                'nombres' => $nombres,
                'apellido_paterno' => $paterno,
                'apellido_materno' => $materno,
                'email' => $this->correo($nombres, $paterno),
                'direccion' => $direccion,
                'fecha_nacimiento' => $nacimiento,
                'funcion_id' => $funciones[$funcion]->id,
                'licencia' => $licencia ? 'Q'.$dni : null,
                'licencia_clase' => $licencia[0] ?? null,
                'licencia_categoria' => $licencia[1] ?? null,
                'telefono' => '9'.$dni,
                'activo' => true,
            ]);

            $this->crearContrato($persona, $tipo, $this->fecha($inicio, inicioDeMes: true), $termino ? $this->fecha($termino, inicioDeMes: false) : null);
            $this->crearAsistencias($persona, $indice);
        }

        $this->renovacionDeCarlos();
        $this->crearVacaciones();
    }

    /**
     * @return array<string, Funcion>
     */
    private function crearFunciones(): array
    {
        foreach (self::FUNCIONES_PERSONALIZADAS as $nombre => $descripcion) {
            Funcion::firstOrCreate(['nombre' => $nombre], ['descripcion' => $descripcion]);
        }

        return Funcion::whereIn('nombre', ['Conductor', 'Ayudante', ...array_keys(self::FUNCIONES_PERSONALIZADAS)])
            ->get()
            ->keyBy('nombre')
            ->all();
    }

    private function crearContrato(Personal $persona, string $tipo, string $inicio, ?string $termino): void
    {
        Contrato::updateOrCreate(
            ['personal_id' => $persona->id, 'tipo' => $tipo, 'fecha_inicio' => $inicio],
            ['fecha_termino' => $termino, 'salario' => 1500],
        );
    }

    /**
     * Carlos tuvo un contrato eventual hace 3 meses. Como deben pasar 2 meses tras un temporal para volver
     * a firmar otro, su contrato actual (este mes) es válido.
     */
    private function renovacionDeCarlos(): void
    {
        $carlos = Personal::where('dni', '70000007')->firstOrFail();
        $anterior = CarbonImmutable::today()->subMonthsNoOverflow(3);

        $this->crearContrato($carlos, Contrato::TIPO_EVENTUAL, $anterior->startOfMonth()->toDateString(), $anterior->endOfMonth()->toDateString());
    }

    private function crearVacaciones(): void
    {
        foreach (self::VACACIONES as [$dni, $desfase, $mesDia, $dias]) {
            $persona = Personal::where('dni', $dni)->firstOrFail();
            $anio = CarbonImmutable::today()->year + $desfase;
            $inicio = CarbonImmutable::parse("{$anio}-{$mesDia}");

            Vacacion::updateOrCreate(
                ['personal_id' => $persona->id, 'anio' => $anio],
                [
                    'estado' => Vacacion::ESTADO_APROBADO,
                    'fecha_solicitud' => $inicio->subDays(15)->toDateString(),
                    'dias_programados' => $dias,
                    'dias_pendientes' => Vacacion::MAXIMO_DIAS_POR_ANIO - $dias,
                    'fecha_inicio' => $inicio->toDateString(),
                    'fecha_fin' => $inicio->addDays($dias - 1)->toDateString(),
                ],
            );
        }
    }

    /**
     * Asistencia de los últimos 4 días hábiles, en el turno de la mañana: casi todos con su entrada
     * (presente o tardanza, según la tolerancia) y algunos ausentes ligados a ese turno.
     * Es determinista (sin azar) para que el resultado sea siempre el mismo.
     */
    private function crearAsistencias(Personal $persona, int $indice): void
    {
        $turnoManana = Turno::where('nombre', 'Mañana')->firstOrFail();

        foreach ($this->ultimosDiasHabiles(4) as $posicion => $dia) {
            $ausente = ($indice * 3 + $posicion + 4) % 11 === 0;

            if ($ausente) {
                Asistencia::updateOrCreate(
                    ['personal_id' => $persona->id, 'fecha' => $dia->toDateString(), 'turno_id' => $turnoManana->id],
                    ['tipo' => null, 'hora_marcado' => null, 'estado' => 'ausente'],
                );

                continue;
            }

            $minutosTarde = ($indice * 7 + $posicion * 3) % 25;
            $hora = sprintf('07:%02d:00', $minutosTarde);
            $tardanza = $minutosTarde > Asistencia::MINUTOS_DE_TOLERANCIA;

            Asistencia::updateOrCreate(
                ['personal_id' => $persona->id, 'fecha' => $dia->toDateString(), 'tipo' => Asistencia::TIPO_ENTRADA],
                ['hora_marcado' => $hora, 'estado' => $tardanza ? 'tardanza' : 'presente', 'turno_id' => $turnoManana->id],
            );
        }
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function ultimosDiasHabiles(int $cantidad): array
    {
        $dias = [];
        $dia = CarbonImmutable::today();

        while (count($dias) < $cantidad) {
            if ($dia->isWeekday()) {
                $dias[] = $dia;
            }
            $dia = $dia->subDay();
        }

        return $dias;
    }

    /**
     * "mes-actual" se convierte en el primer o el último día de este mes; cualquier otra cosa es una fecha fija.
     */
    private function fecha(string $valor, bool $inicioDeMes): string
    {
        if ($valor !== self::MES_ACTUAL) {
            return $valor;
        }

        $hoy = CarbonImmutable::today();

        return ($inicioDeMes ? $hoy->startOfMonth() : $hoy->endOfMonth())->toDateString();
    }

    private function correo(string $nombres, string $paterno): string
    {
        $primerNombre = explode(' ', $nombres)[0];

        return strtolower($this->sinTildes($primerNombre).'.'.$this->sinTildes($paterno)).'@example.com';
    }

    private function sinTildes(string $texto): string
    {
        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N']);
    }
}
