@extends('layouts.panel')

@section('title', 'Nueva Asistencia - RECOLECTA')
@section('greeting', 'Nueva Asistencia')
@section('role', 'Registrar la asistencia de una persona')

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <form method="POST" action="{{ route('panel.personal.asistencias.store') }}">
            @csrf

            @include('panel.personal.asistencias._formulario', ['asistencia' => null])

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-verde">
                    <i class="bi bi-check-lg me-1"></i> Guardar
                </button>
                <a href="{{ route('panel.personal.asistencias.index') }}" class="btn btn-outline-neutro">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
