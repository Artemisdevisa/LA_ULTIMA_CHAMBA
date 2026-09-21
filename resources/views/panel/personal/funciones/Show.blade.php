@extends('layouts.panel')

@section('title', 'Detalle de Función - RECOLECTA')
@section('greeting', 'Detalle de Función')
@section('role', 'Información de la función')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <dl class="row mb-4">
            <dt class="col-sm-3">Nombre</dt>
            <dd class="col-sm-9">{{ $funcion->nombre }}</dd>

            <dt class="col-sm-3">Descripción</dt>
            <dd class="col-sm-9">{{ $funcion->descripcion ?? '—' }}</dd>

            <dt class="col-sm-3">Tipo</dt>
            <dd class="col-sm-9">
                @if ($funcion->es_predefinida)
                    <span class="etiqueta etiqueta-azul">Predefinida</span>
                @else
                    <span class="etiqueta etiqueta-gris">Personalizada</span>
                @endif
            </dd>

            <dt class="col-sm-3">Personal asignado</dt>
            <dd class="col-sm-9">{{ $funcion->personal_count }}</dd>

            <dt class="col-sm-3">Creada el</dt>
            <dd class="col-sm-9">{{ $funcion->created_at->format('d/m/Y') }}</dd>

            <dt class="col-sm-3">Actualizada el</dt>
            <dd class="col-sm-9">{{ $funcion->updated_at->format('d/m/Y') }}</dd>
        </dl>

        <div class="d-flex gap-2">
            <a href="{{ route('panel.personal.funciones.index') }}" class="btn btn-outline-neutro">Volver</a>
            <a href="{{ route('panel.personal.funciones.edit', $funcion) }}" class="btn btn-verde">Editar</a>
        </div>
    </div>
@endsection
