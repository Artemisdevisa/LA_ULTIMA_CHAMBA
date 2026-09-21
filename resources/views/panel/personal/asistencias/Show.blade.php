@extends('layouts.panel')

@section('title', 'Detalle de Asistencia - RECOLECTA')
@section('greeting', 'Detalle de Asistencia')
@section('role', 'Información de la asistencia')

@section('content')
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <dl class="row mb-4">
            <dt class="col-sm-3">Personal</dt>
            <dd class="col-sm-9">{{ $asistencia->personal->nombre }}</dd>

            <dt class="col-sm-3">Fecha</dt>
            <dd class="col-sm-9">{{ $asistencia->fecha->format('d/m/Y') }}</dd>

            <dt class="col-sm-3">Hora de marcado</dt>
            <dd class="col-sm-9">{{ $asistencia->hora_marcado ? substr($asistencia->hora_marcado, 0, 5) : '—' }}</dd>

            <dt class="col-sm-3">Estado</dt>
            <dd class="col-sm-9">{{ ucfirst($asistencia->estado) }}</dd>
        </dl>

        <div class="d-flex gap-2">
            <a href="{{ route('panel.personal.asistencias.index') }}" class="btn btn-outline-neutro">Volver</a>
            <a href="{{ route('panel.personal.asistencias.edit', $asistencia) }}" class="btn btn-verde">Editar</a>
        </div>
    </div>
@endsection
