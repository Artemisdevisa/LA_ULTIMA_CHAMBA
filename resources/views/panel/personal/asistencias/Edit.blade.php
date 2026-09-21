@extends('layouts.panel')

@section('title', 'Editar Asistencia - RECOLECTA')
@section('greeting', 'Editar Asistencia')
@section('role', 'Modificar la asistencia de una persona')

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <form method="POST" action="{{ route('panel.personal.asistencias.update', $asistencia) }}">
            @csrf
            @method('PUT')

            @include('panel.personal.asistencias._formulario')

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-verde">
                    <i class="bi bi-check-lg me-1"></i> Actualizar
                </button>
                <a href="{{ route('panel.personal.asistencias.index') }}" class="btn btn-outline-neutro">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
