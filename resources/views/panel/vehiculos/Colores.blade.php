@extends('layouts.panel')

@section('title', 'Colores - RECOLECTA')
@section('greeting', 'Colores')
@section('role', 'Gestión de vehículos')

@section('content')

    <div class="mb-4">
        <a href="{{ route('panel.vehiculos.index') }}" class="btn btn-sm btn-outline-oscuro">
            <i class="bi bi-arrow-left me-1"></i> Volver a Vehículos
        </a>
    </div>

    <div class="tarjeta shadow-sm p-5 text-center">
        <i class="bi bi-cone-striped display-4" style="color: var(--color-warning);"></i>
        <h5 class="fw-bold mt-3 mb-1">Módulo en construcción</h5>
        <p class="small texto-suave mb-0">Esta sección estará disponible próximamente.</p>
    </div>

@endsection
