<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Funcion;

class FuncionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $funciones = Funcion::all();
        return view('panel.personal.funciones.Index', ['funciones' => $funciones]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('panel.personal.funciones.Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre'=>'required|string|max:100|unique:funciones,nombre',
            'descripcion'=>'nullable|string|max:255',
            'es_predefinida'=>'boolean'
        ]);
        Funcion::create($datos);
        return redirect()->route('panel.personal.funciones.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
