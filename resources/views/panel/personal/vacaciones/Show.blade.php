@extends('layouts.panel')

@section('title', 'Detalle de Vacaciones - RECOLECTA')
@section('greeting', 'Detalle de Vacaciones')
@section('role', 'Información de las vacaciones')

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <dl class="row mb-4">
            <dt class="col-sm-3">Personal</dt>
            <dd class="col-sm-9">{{ $vacacion->personal->nombre }}</dd>

            <dt class="col-sm-3">Año</dt>
            <dd class="col-sm-9">{{ $vacacion->anio }}</dd>

            <dt class="col-sm-3">Días programados</dt>
            <dd class="col-sm-9">{{ $vacacion->dias_programados }}</dd>

            <dt class="col-sm-3">Días pendientes</dt>
            <dd class="col-sm-9">{{ $vacacion->dias_pendientes }}</dd>
        </dl>

        <div class="d-flex gap-2">
            <a href="{{ route('panel.personal.vacaciones.index') }}" class="btn btn-outline-neutro">Volver</a>
            <a href="{{ route('panel.personal.vacaciones.edit', $vacacion) }}" class="btn btn-verde">Editar</a>
        </div>
    </div>
@endsection
