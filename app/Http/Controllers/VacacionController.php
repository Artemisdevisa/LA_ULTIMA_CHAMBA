<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Vacacion;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VacacionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        $vacaciones = Vacacion::with('personal')
            ->when($busqueda !== '', fn ($consulta) => $consulta->whereHas('personal', fn ($p) => $p->buscar($busqueda)))
            ->orderByDesc('anio')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('panel.personal.vacaciones._tabla', ['vacaciones' => $vacaciones]);
        }

        // Al crear solo se ofrece personal con derecho a vacaciones; al editar, la persona de cada fila
        // debe seguir apareciendo aunque su contrato haya cambiado.
        $personal = Personal::where(function ($consulta) use ($vacaciones) {
            $consulta->conDerechoAVacaciones()->orWhereIn('id', $vacaciones->pluck('personal_id'));
        })->ordenado()->get();

        $usoAnual = Vacacion::selectRaw('personal_id, anio, SUM(dias_programados) as total')
            ->groupBy('personal_id', 'anio')
            ->get()
            ->groupBy('personal_id')
            ->map(fn ($filas) => $filas->pluck('total', 'anio'));

        return view('panel.personal.vacaciones.Index', [
            'vacaciones' => $vacaciones,
            'personal' => $personal,
            'usoAnual' => $usoAnual,
            'busqueda' => $busqueda,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $reglas = $this->reglas($request, $request->input('personal_id')) + [
            'personal_id' => [
                'required',
                Rule::exists('contratos', 'personal_id')->whereIn('tipo', Contrato::TIPOS_CON_VACACIONES),
            ],
        ];

        $datos = $request->validate($reglas);

        Vacacion::create($this->conDias($datos, $datos['personal_id'], null));

        return redirect()->route('panel.personal.vacaciones.index')->with('exito', 'Vacaciones registradas correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Vacacion $vacacion): RedirectResponse
    {
        $reglas = $this->reglas($request, $vacacion->personal_id, $vacacion);

        $datos = $request->validate($reglas);

        $vacacion->update($this->conDias($datos, $vacacion->personal_id, $vacacion->id));

        return redirect()->route('panel.personal.vacaciones.index')->with('exito', 'Vacaciones actualizadas correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Vacacion $vacacion): RedirectResponse
    {
        $vacacion->delete();

        return redirect()->route('panel.personal.vacaciones.index')->with('exito', 'Vacaciones eliminadas correctamente.');
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function conDias(array $datos, mixed $personalId, ?int $ignorarId): array
    {
        $dias = $this->diasDelPeriodo($datos['fecha_inicio'], $datos['fecha_fin']);
        $usadosAntes = $this->diasYaUsados($personalId, $datos['anio'], $ignorarId);

        return $datos + [
            'dias_programados' => $dias,
            'dias_pendientes' => Vacacion::MAXIMO_DIAS_POR_ANIO - $usadosAntes - $dias,
        ];
    }

    private function diasDelPeriodo(mixed $inicio, mixed $fin): int
    {
        return (int) round((strtotime((string) $fin) - strtotime((string) $inicio)) / 86400) + 1;
    }

    /**
     * Suma los días ya registrados para esa persona en ese año, sin contar el periodo que se está editando.
     */
    private function diasYaUsados(mixed $personalId, mixed $anio, ?int $ignorarId = null): int
    {
        return (int) Vacacion::where('personal_id', $personalId)
            ->where('anio', $anio)
            ->when($ignorarId, fn ($consulta, $id) => $consulta->where('id', '!=', $id))
            ->sum('dias_programados');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function reglas(Request $request, mixed $personalId, ?Vacacion $vacacion = null): array
    {
        $maximo = Vacacion::MAXIMO_DIAS_POR_ANIO;
        $anio = (int) $request->input('anio');

        return [
            'anio' => ['required', 'integer', 'min:2000', 'max:'.((int) now()->year + 1)],
            'fecha_inicio' => ['required', 'date', "after_or_equal:{$anio}-01-01", "before_or_equal:{$anio}-12-31"],
            'fecha_fin' => [
                'required',
                'date',
                'after_or_equal:fecha_inicio',
                function (string $atributo, mixed $valor, Closure $fallar) use ($request, $personalId, $anio, $maximo, $vacacion) {
                    $inicio = $request->input('fecha_inicio');

                    if (! strtotime((string) $inicio) || ! strtotime((string) $valor)) {
                        return;
                    }

                    $dias = $this->diasDelPeriodo($inicio, $valor);
                    $usados = $this->diasYaUsados($personalId, $anio, $vacacion?->id);

                    if ($usados + $dias > $maximo) {
                        $disponibles = max($maximo - $usados, 0);
                        $fallar("Ya se registraron {$usados} de {$maximo} días de {$anio} para esta persona (quedan {$disponibles}). Ese saldo recién se renueva el próximo año.");
                    }

                    if (! Personal::whereKey($personalId)->conContratoVigente($inicio, $valor, Contrato::TIPOS_CON_VACACIONES)->exists()) {
                        $fallar('Las vacaciones deben estar dentro del periodo de un contrato nombrado o permanente de la persona.');
                    }

                    $seCruza = Vacacion::where('personal_id', $personalId)
                        ->when($vacacion, fn ($consulta) => $consulta->where('id', '!=', $vacacion->id))
                        ->where('fecha_inicio', '<=', $valor)
                        ->where('fecha_fin', '>=', $inicio)
                        ->exists();

                    if ($seCruza) {
                        $fallar('Este periodo se cruza con otras vacaciones ya registradas de la misma persona.');
                    }
                },
            ],
        ];
    }
}
