<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Personal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AsistenciaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'personal_id' => 'nullable|exists:personal,id',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ]);

        $asistencias = Asistencia::with('personal')
            ->when($filtros['personal_id'] ?? null, fn ($consulta, $id) => $consulta->where('personal_id', $id))
            ->when($filtros['desde'] ?? null, fn ($consulta, $desde) => $consulta->whereDate('fecha', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($consulta, $hasta) => $consulta->whereDate('fecha', '<=', $hasta))
            ->orderByDesc('fecha')
            ->paginate(15)
            ->withQueryString();

        return view('panel.personal.asistencias.Index', [
            'asistencias' => $asistencias,
            'personal' => Personal::orderBy('nombre')->get(),
            'filtros' => $filtros,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('panel.personal.asistencias.Create', ['personal' => Personal::orderBy('nombre')->get()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $reglas = ['personal_id' => ['required', 'exists:personal,id']] + $this->reglas();
        $reglas['fecha'][] = Rule::unique('asistencias', 'fecha')->where('personal_id', $request->input('personal_id'));

        Asistencia::create($request->validate($reglas));

        return redirect()->route('panel.personal.asistencias.index')->with('exito', 'Asistencia registrada correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Asistencia $asistencia): View
    {
        $asistencia->load('personal');

        return view('panel.personal.asistencias.Show', ['asistencia' => $asistencia]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Asistencia $asistencia): View
    {
        return view('panel.personal.asistencias.Edit', ['asistencia' => $asistencia->load('personal')]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Asistencia $asistencia): RedirectResponse
    {
        $reglas = $this->reglas();
        $reglas['fecha'][] = Rule::unique('asistencias', 'fecha')
            ->where('personal_id', $asistencia->personal_id)
            ->ignore($asistencia->id);

        $asistencia->update($request->validate($reglas));

        return redirect()->route('panel.personal.asistencias.index')->with('exito', 'Asistencia actualizada correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Asistencia $asistencia): RedirectResponse
    {
        $asistencia->delete();

        return redirect()->route('panel.personal.asistencias.index')->with('exito', 'Asistencia eliminada correctamente.');
    }

    /**
     * Una asistencia por persona y por día. Quien falta no tiene hora de marcado.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglas(): array
    {
        return [
            'fecha' => ['required', 'date'],
            'hora_marcado' => ['nullable', 'required_unless:estado,falta', 'date_format:H:i'],
            'estado' => ['required', Rule::in(Asistencia::ESTADOS)],
        ];
    }
}
