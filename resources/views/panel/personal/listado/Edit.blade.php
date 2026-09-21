@extends('layouts.panel')

@section('title', 'Editar Personal - RECOLECTA')
@section('greeting', 'Editar Personal')
@section('role', 'Modificar los datos del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <form method="POST" action="{{ route('panel.personal.listado.update', $personal) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('panel.personal.listado._formulario')

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-verde">
                    <i class="bi bi-check-lg me-1"></i> Actualizar
                </button>
                <a href="{{ route('panel.personal.listado.index') }}" class="btn btn-outline-neutro">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
