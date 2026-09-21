@extends('layouts.panel')

@section('title', 'Nuevo Personal - RECOLECTA')
@section('greeting', 'Nuevo Personal')
@section('role', 'Registrar una persona del personal operativo')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <form method="POST" action="{{ route('panel.personal.listado.store') }}" enctype="multipart/form-data">
            @csrf

            @include('panel.personal.listado._formulario', ['personal' => null])

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-verde">
                    <i class="bi bi-check-lg me-1"></i> Guardar
                </button>
                <a href="{{ route('panel.personal.listado.index') }}" class="btn btn-outline-neutro">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
