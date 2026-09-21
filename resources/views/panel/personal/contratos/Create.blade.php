@extends('layouts.panel')

@section('title', 'Nuevo Contrato - RECOLECTA')
@section('greeting', 'Nuevo Contrato')
@section('role', 'Registrar un contrato del personal')

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <form method="POST" action="{{ route('panel.personal.contratos.store') }}">
            @csrf

            @include('panel.personal.contratos._formulario', ['contrato' => null])

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-verde">
                    <i class="bi bi-check-lg me-1"></i> Guardar
                </button>
                <a href="{{ route('panel.personal.contratos.index') }}" class="btn btn-outline-neutro">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
