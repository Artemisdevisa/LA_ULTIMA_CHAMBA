@extends('layouts.panel')

@section('title', 'Sin permiso - RECOLECTA')
@section('greeting', 'Sin permiso')
@section('role', 'Esta acción no está disponible para tu función')

@section('content')

    <div class="tarjeta shadow-sm p-5 text-center">
        <i class="bi bi-shield-exclamation display-4" style="color: var(--color-danger);"></i>
        <h5 class="fw-bold mt-3 mb-1">No tienes permiso para esto</h5>
        <p class="texto-suave mb-4">
            {{ $exception->getMessage() ?: 'Tu función no tiene permiso para entrar aquí.' }}
            Si crees que deberías tener acceso, pídele a un administrador que revise los permisos de tu función.
        </p>
        <div>
            {{-- Vuelve a la página anterior (la que lo trajo hasta aquí), que ya sabemos que pudo ver. --}}
            <button type="button" class="btn btn-sm btn-outline-oscuro" onclick="history.back()">
                <i class="bi bi-arrow-left me-1"></i> Atrás
            </button>
        </div>
    </div>

@endsection
