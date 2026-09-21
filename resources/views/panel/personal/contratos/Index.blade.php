@extends('layouts.panel')

@section('title', 'Contratos - RECOLECTA')
@section('greeting', 'Contratos')
@section('role', 'Contratos del personal')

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

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
            <a href="{{ route('panel.personal.contratos.create') }}" class="btn btn-verde">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Contrato
            </a>
        </div>
    </div>

    {{-- ============ TABLA DE CONTRATOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Personal</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Inicio</th>
                        <th scope="col">Término</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contratos as $contrato)
                        <tr>
                            <td class="fw-bold">{{ $contrato->personal->nombre }}</td>
                            <td><span class="etiqueta {{ $etiquetasContrato[$contrato->tipo] ?? 'etiqueta-gris' }}">{{ ucfirst($contrato->tipo) }}</span></td>
                            <td>{{ $contrato->fecha_inicio->format('d/m/Y') }}</td>
                            <td>{{ $contrato->fecha_termino?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <a href="{{ route('panel.personal.contratos.show', $contrato) }}" class="btn btn-sm btn-outline-oscuro" title="Ver detalle">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('panel.personal.contratos.edit', $contrato) }}" class="btn btn-sm btn-outline-neutro" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    @include('panel.personal._eliminar', [
                                        'ruta' => route('panel.personal.contratos.destroy', $contrato),
                                        'mensaje' => '¿Estás seguro de que deseas eliminar este contrato?',
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">No hay contratos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $contratos->links('pagination::bootstrap-5') }}
    </div>

@endsection
