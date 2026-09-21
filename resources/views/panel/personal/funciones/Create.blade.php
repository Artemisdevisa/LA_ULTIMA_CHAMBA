@extends('layouts.panel')

@section('title', 'Nueva Función - RECOLECTA')
@section('greeting', 'Nueva Función')
@section('role', 'Registrar una función del personal')

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <form method="POST" action="{{ route('panel.personal.funciones.store') }}">
            @csrf

            <div class="mb-3">
                <label for="nombre" class="form-label fw-semibold">Nombre</label>
                <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre') }}">
                @error('nombre')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="descripcion" class="form-label fw-semibold">Descripción</label>
                <textarea name="descripcion" id="descripcion" rows="3" class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion') }}</textarea>
                @error('descripcion')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-verde">
                    <i class="bi bi-check-lg me-1"></i> Guardar
                </button>
                <a href="{{ route('panel.personal.funciones.index') }}" class="btn btn-outline-neutro">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
