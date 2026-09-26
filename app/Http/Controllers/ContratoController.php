<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Personal;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContratoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $contratos = Contrato::with('personal')->latest('fecha_inicio')->paginate(10);
        $personal = Personal::ordenado()->get();

        return view('panel.personal.contratos.Index', ['contratos' => $contratos, 'personal' => $personal]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'personal_id' => ['required', 'exists:personal,id'],
            'tipo' => ['required', Rule::in(Contrato::TIPOS)],
            'fecha_inicio' => ['required', 'date'],
            'fecha_termino' => $this->reglaDeTermino($request),
        ]);
        Contrato::create($datos);

        return redirect()->route('panel.personal.contratos.index')->with('exito', 'Contrato registrado correctamente.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Contrato $contrato): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(Contrato::TIPOS)],
            'fecha_inicio' => ['required', 'date'],
            'fecha_termino' => $this->reglaDeTermino($request),
        ]);
        $contrato->update($datos);

        return redirect()->route('panel.personal.contratos.index')->with('exito', 'Contrato actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Contrato $contrato): RedirectResponse
    {
        $contrato->delete();

        return redirect()->route('panel.personal.contratos.index')->with('exito', 'Contrato eliminado correctamente.');
    }

    /**
     * @return array<int, mixed>
     */
    private function reglaDeTermino(Request $request): array
    {
        $esEventual = $request->input('tipo') === Contrato::TIPO_EVENTUAL;
        $meses = Contrato::MESES_MAXIMOS_EVENTUAL;

        return [
            'nullable',
            'date',
            'after_or_equal:fecha_inicio',
            Rule::requiredIf($esEventual),
            function (string $atributo, mixed $termino, Closure $fallar) use ($request, $esEventual, $meses) {
                $inicio = strtotime((string) $request->input('fecha_inicio'));

                if ($esEventual && $inicio && strtotime((string) $termino) > strtotime("+{$meses} months", $inicio)) {
                    $fallar("Un contrato eventual dura como máximo {$meses} meses.");
                }
            },
        ];
    }
}
