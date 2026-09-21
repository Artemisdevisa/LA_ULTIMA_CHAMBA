@extends('layouts.panel')

@section('title', 'Editar Contrato - RECOLECTA')
@section('greeting', 'Editar Contrato')
@section('role', 'Modificar un contrato del personal')

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <form method="POST" action="{{ route('panel.personal.contratos.update', $contrato) }}">
            @csrf
            @method('PUT')

            @include('panel.personal.contratos._formulario')

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-verde">
                    <i class="bi bi-check-lg me-1"></i> Actualizar
                </button>
                <a href="{{ route('panel.personal.contratos.index') }}" class="btn btn-outline-neutro">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
