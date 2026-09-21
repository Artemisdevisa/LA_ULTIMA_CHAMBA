@extends('layouts.panel')

@section('title', 'Detalle de Contrato - RECOLECTA')
@section('greeting', 'Detalle de Contrato')
@section('role', 'Información del contrato')

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <dl class="row mb-4">
            <dt class="col-sm-3">Personal</dt>
            <dd class="col-sm-9">{{ $contrato->personal->nombre }}</dd>

            <dt class="col-sm-3">Tipo</dt>
            <dd class="col-sm-9">{{ ucfirst($contrato->tipo) }}</dd>

            <dt class="col-sm-3">Inicio</dt>
            <dd class="col-sm-9">{{ $contrato->fecha_inicio->format('d/m/Y') }}</dd>

            <dt class="col-sm-3">Término</dt>
            <dd class="col-sm-9">{{ $contrato->fecha_termino?->format('d/m/Y') ?? '—' }}</dd>
        </dl>

        <div class="d-flex gap-2">
            <a href="{{ route('panel.personal.contratos.index') }}" class="btn btn-outline-neutro">Volver</a>
            <a href="{{ route('panel.personal.contratos.edit', $contrato) }}" class="btn btn-verde">Editar</a>
        </div>
    </div>
@endsection
