<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Personal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContratoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $contratos = Contrato::with('personal')->latest('fecha_inicio')->paginate(10);

        return view('panel.personal.contratos.Index', ['contratos' => $contratos]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('panel.personal.contratos.Create', ['personal' => Personal::orderBy('nombre')->get()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['personal_id' => 'required|exists:personal,id'] + $this->reglas($request));

        Contrato::create($datos);

        return redirect()->route('panel.personal.contratos.index')->with('exito', 'Contrato registrado correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Contrato $contrato): View
    {
        $contrato->load('personal');

        return view('panel.personal.contratos.Show', ['contrato' => $contrato]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Contrato $contrato): View
    {
        return view('panel.personal.contratos.Edit', ['contrato' => $contrato->load('personal')]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Contrato $contrato): RedirectResponse
    {
        $contrato->update($request->validate($this->reglas($request)));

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
     * El contrato eventual siempre debe tener fecha de término.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglas(Request $request): array
    {
        return [
            'tipo' => ['required', Rule::in(Contrato::TIPOS)],
            'fecha_inicio' => ['required', 'date'],
            'fecha_termino' => [
                'nullable',
                'date',
                'after_or_equal:fecha_inicio',
                Rule::requiredIf($request->input('tipo') === Contrato::TIPO_EVENTUAL),
            ],
        ];
    }
}
