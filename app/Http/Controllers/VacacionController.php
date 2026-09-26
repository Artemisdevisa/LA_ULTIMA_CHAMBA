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
    public function index(): View
    {
        $vacaciones = Vacacion::with('personal')->orderByDesc('anio')->paginate(10);

        // Al crear solo se ofrece personal con derecho a vacaciones; al editar, la persona de cada fila
        // debe seguir apareciendo aunque su contrato haya cambiado.
        $personal = Personal::where(function ($consulta) use ($vacaciones) {
            $consulta->conDerechoAVacaciones()->orWhereIn('id', $vacaciones->pluck('personal_id'));
        })->ordenado()->get();

        return view('panel.personal.vacaciones.Index', ['vacaciones' => $vacaciones, 'personal' => $personal]);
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
        $reglas['anio'][] = Rule::unique('vacaciones', 'anio')->where('personal_id', $request->input('personal_id'));

        Vacacion::create($this->conDias($request->validate($reglas)));

        return redirect()->route('panel.personal.vacaciones.index')->with('exito', 'Vacaciones registradas correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Vacacion $vacacion): RedirectResponse
    {
        $reglas = $this->reglas($request, $vacacion->personal_id);
        $reglas['anio'][] = Rule::unique('vacaciones', 'anio')
            ->where('personal_id', $vacacion->personal_id)
            ->ignore($vacacion->id);

        $vacacion->update($this->conDias($request->validate($reglas)));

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
    private function conDias(array $datos): array
    {
        $dias = $this->diasDelPeriodo($datos['fecha_inicio'], $datos['fecha_fin']);

        return $datos + [
            'dias_programados' => $dias,
            'dias_pendientes' => Vacacion::MAXIMO_DIAS_POR_ANIO - $dias,
        ];
    }

    private function diasDelPeriodo(mixed $inicio, mixed $fin): int
    {
        return (int) round((strtotime((string) $fin) - strtotime((string) $inicio)) / 86400) + 1;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function reglas(Request $request, mixed $personalId): array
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
                function (string $atributo, mixed $valor, Closure $fallar) use ($request, $maximo) {
                    $inicio = strtotime((string) $request->input('fecha_inicio'));

                    if ($inicio && strtotime((string) $valor) && $this->diasDelPeriodo($request->input('fecha_inicio'), $valor) > $maximo) {
                        $fallar("El periodo no puede superar los {$maximo} días por año.");
                    }
                },
                function (string $atributo, mixed $valor, Closure $fallar) use ($request, $personalId) {
                    $inicio = $request->input('fecha_inicio');

                    if ($personalId && strtotime((string) $inicio) && strtotime((string) $valor)
                        && ! Personal::whereKey($personalId)->conContratoVigente($inicio, $valor, Contrato::TIPOS_CON_VACACIONES)->exists()) {
                        $fallar('Las vacaciones deben estar dentro del periodo de un contrato nombrado o permanente de la persona.');
                    }
                },
            ],
        ];
    }
}
