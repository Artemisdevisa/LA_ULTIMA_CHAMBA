@extends('layouts.panel')

@section('title', 'Detalle de Personal - RECOLECTA')
@section('greeting', 'Detalle de Personal')
@section('role', 'Información del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @php
        $etiquetasContrato = [
            'nombrado' => 'etiqueta-verde',
            'permanente' => 'etiqueta-azul',
            'eventual' => 'etiqueta-ambar',
        ];
    @endphp

    <div class="tarjeta shadow-sm p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap gap-4">
            <div>
                @if ($personal->urlImagen())
                    <img src="{{ $personal->urlImagen() }}" alt="Foto de {{ $personal->nombre_completo }}" class="foto-personal-grande">
                @else
                    <span class="foto-personal-grande foto-vacia fs-1"><i class="bi bi-person"></i></span>
                @endif
            </div>

            <dl class="row mb-0 flex-grow-1">
                <dt class="col-sm-3">Nombre</dt>
                <dd class="col-sm-9">{{ $personal->nombre_completo }}</dd>

                <dt class="col-sm-3">DNI</dt>
                <dd class="col-sm-9">{{ $personal->dni }}</dd>

                <dt class="col-sm-3">Licencia</dt>
                <dd class="col-sm-9">
                    @if ($personal->licencia)
                        {{ $personal->licencia }}
                        @if ($personal->licencia_clase)
                            <span class="texto-suave">— Clase {{ $personal->licencia_clase }}, categoría {{ $personal->licencia_categoria }}</span>
                        @endif
                    @else
                        —
                    @endif
                </dd>

                <dt class="col-sm-3">Correo</dt>
                <dd class="col-sm-9">{{ $personal->email }}</dd>

                <dt class="col-sm-3">Dirección</dt>
                <dd class="col-sm-9">{{ $personal->direccion ?? '—' }}</dd>

                <dt class="col-sm-3">Nacimiento</dt>
                <dd class="col-sm-9">{{ $personal->fecha_nacimiento->format('d/m/Y') }}</dd>

                <dt class="col-sm-3">Función</dt>
                <dd class="col-sm-9"><span class="etiqueta etiqueta-azul">{{ $personal->funcion->nombre }}</span></dd>
            </dl>
        </div>

        <div class="d-flex gap-2 mt-4">
            <a href="{{ route('panel.personal.listado.index') }}" class="btn btn-outline-neutro">Volver</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="tarjeta shadow-sm p-3 p-md-4 h-100">
                <h6 class="fw-bold mb-3">Contratos</h6>
                <div class="table-responsive">
                    <table class="table tabla-panel align-middle">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Inicio</th>
                                <th>Término</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($personal->contratos as $contrato)
                                <tr>
                                    <td><span class="etiqueta {{ $etiquetasContrato[$contrato->tipo] ?? 'etiqueta-gris' }}">{{ ucfirst($contrato->tipo) }}</span></td>
                                    <td>{{ $contrato->fecha_inicio->format('d/m/Y') }}</td>
                                    <td>{{ $contrato->fecha_termino?->format('d/m/Y') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center texto-suave py-3">Sin contratos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="tarjeta shadow-sm p-3 p-md-4 h-100">
                <h6 class="fw-bold mb-3">Vacaciones</h6>
                <div class="table-responsive">
                    <table class="table tabla-panel align-middle">
                        <thead>
                            <tr>
                                <th>Año</th>
                                <th>Programados</th>
                                <th>Pendientes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($personal->vacaciones as $vacacion)
                                <tr>
                                    <td>{{ $vacacion->anio }}</td>
                                    <td>{{ $vacacion->dias_programados }}</td>
                                    <td>{{ $vacacion->dias_pendientes }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center texto-suave py-3">Sin vacaciones registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

@endsection
