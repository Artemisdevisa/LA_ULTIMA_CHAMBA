@extends('layouts.panel')

@section('title', 'Nuevas Vacaciones - RECOLECTA')
@section('greeting', 'Nuevas Vacaciones')
@section('role', 'Registrar las vacaciones de un año')

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <form method="POST" action="{{ route('panel.personal.vacaciones.store') }}">
            @csrf

            @include('panel.personal.vacaciones._formulario', ['vacacion' => null])

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-verde">
                    <i class="bi bi-check-lg me-1"></i> Guardar
                </button>
                <a href="{{ route('panel.personal.vacaciones.index') }}" class="btn btn-outline-neutro">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
