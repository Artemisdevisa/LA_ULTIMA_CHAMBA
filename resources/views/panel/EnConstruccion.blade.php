@extends('layouts.panel')

@section('title', $modulo.' - RECOLECTA')
@section('greeting', $modulo)
@section('role', $descripcion)

@section('content')

    <div class="tarjeta shadow-sm p-5 text-center">
        <i class="bi bi-cone-striped display-4" style="color: var(--color-warning);"></i>
        <h5 class="fw-bold mt-3 mb-1">Módulo en construcción</h5>
        <p class="texto-suave mb-4">
            El módulo <strong>{{ $modulo }}</strong> aún no está disponible.
        </p>
        <div>
            <a href="{{ route('panel.dashboard') }}" class="btn btn-sm btn-outline-oscuro">
                <i class="bi bi-arrow-left me-1"></i> Volver al dashboard
            </a>
        </div>
    </div>

@endsection
