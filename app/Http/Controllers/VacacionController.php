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

        return view('panel.personal.vacaciones.Index', ['vacaciones' => $vacaciones]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('panel.personal.vacaciones.Create', [
            'personal' => Personal::conDerechoAVacaciones()->orderBy('nombre')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $reglas = $this->reglas($request) + [
            'personal_id' => [
                'required',
                Rule::exists('contratos', 'personal_id')->whereIn('tipo', Contrato::TIPOS_CON_VACACIONES),
            ],
        ];
        $reglas['anio'][] = Rule::unique('vacaciones', 'anio')->where('personal_id', $request->input('personal_id'));

        Vacacion::create($request->validate($reglas));

        return redirect()->route('panel.personal.vacaciones.index')->with('exito', 'Vacaciones registradas correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Vacacion $vacacion): View
    {
        $vacacion->load('personal');

        return view('panel.personal.vacaciones.Show', ['vacacion' => $vacacion]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Vacacion $vacacion): View
    {
        return view('panel.personal.vacaciones.Edit', ['vacacion' => $vacacion->load('personal')]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Vacacion $vacacion): RedirectResponse
    {
        $reglas = $this->reglas($request);
        $reglas['anio'][] = Rule::unique('vacaciones', 'anio')
            ->where('personal_id', $vacacion->personal_id)
            ->ignore($vacacion->id);

        $vacacion->update($request->validate($reglas));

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
     * Máximo 30 días por año entre programados y pendientes.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglas(Request $request): array
    {
        $maximo = Vacacion::MAXIMO_DIAS_POR_ANIO;

        return [
            'anio' => ['required', 'integer', 'min:2000', 'max:'.((int) now()->year + 1)],
            'dias_programados' => ['required', 'integer', 'min:0', 'max:'.$maximo],
            'dias_pendientes' => [
                'required',
                'integer',
                'min:0',
                'max:'.$maximo,
                function (string $atributo, mixed $valor, Closure $fallar) use ($request, $maximo) {
                    if ((int) $request->input('dias_programados') + (int) $valor > $maximo) {
                        $fallar("Los días programados y pendientes no pueden superar {$maximo} por año.");
                    }
                },
            ],
        ];
    }
}
