@extends('layouts.panel')

@section('title', 'Recorridos realizados - RECOLECTA')
@section('greeting', 'Gestión de Recorridos')
@section('role', 'Historial de recorridos ejecutados y su trayecto GPS')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')
    @include('panel.recorridos._pestanas')

    {{-- ============ FILTROS ============ --}}
    <form method="GET" action="{{ route('panel.recorridos.historial') }}" class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-lg-2">
                <label for="desde" class="form-label small fw-semibold mb-1">Desde</label>
                <input type="date" name="desde" id="desde" class="form-control" value="{{ $filtros['desde'] }}">
            </div>
            <div class="col-6 col-lg-2">
                <label for="hasta" class="form-label small fw-semibold mb-1">Hasta</label>
                <input type="date" name="hasta" id="hasta" class="form-control" value="{{ $filtros['hasta'] }}">
            </div>
            <div class="col-12 col-md-4 col-lg-2">
                <label for="conductor_id" class="form-label small fw-semibold mb-1">Conductor</label>
                <select name="conductor_id" id="conductor_id" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($conductores as $conductor)
                        <option value="{{ $conductor->id }}" @selected((int) ($filtros['conductor_id'] ?? 0) === $conductor->id)>
                            {{ $conductor->nombre_completo }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <label for="zona_id" class="form-label small fw-semibold mb-1">Zona</label>
                <select name="zona_id" id="zona_id" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($zonas as $zona)
                        <option value="{{ $zona->id }}" @selected((int) ($filtros['zona_id'] ?? 0) === $zona->id)>{{ $zona->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <label for="estado" class="form-label small fw-semibold mb-1">Estado</label>
                <select name="estado" id="estado" class="form-select">
                    <option value="">Todos</option>
                    <option value="completado" @selected(($filtros['estado'] ?? '') === 'completado')>Completado</option>
                    <option value="en_curso" @selected(($filtros['estado'] ?? '') === 'en_curso')>En curso</option>
                    <option value="cancelado" @selected(($filtros['estado'] ?? '') === 'cancelado')>Cancelado</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-verde flex-fill">
                    <i class="bi bi-funnel me-1"></i> Filtrar
                </button>
                <a href="{{ route('panel.recorridos.historial') }}" class="btn btn-outline-secondary" title="Limpiar filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </div>
    </form>

    {{-- ============ RESUMEN DEL RANGO ============ --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="tarjeta shadow-sm h-100 p-3">
                <i class="bi bi-signpost-2 fs-4 icono-metrica"></i>
                <div class="display-6 fw-bold mt-2">{{ $conteos->sum() }}</div>
                <div class="small texto-suave">Recorridos en el rango</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="tarjeta shadow-sm h-100 p-3">
                <i class="bi bi-check-circle fs-4 icono-metrica"></i>
                <div class="display-6 fw-bold mt-2">{{ $conteos['completado'] ?? 0 }}</div>
                <div class="small texto-suave">Completados</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="tarjeta shadow-sm h-100 p-3">
                <i class="bi bi-broadcast fs-4 icono-metrica"></i>
                <div class="display-6 fw-bold mt-2">{{ $conteos['en_curso'] ?? 0 }}</div>
                <div class="small texto-suave">En curso</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="tarjeta shadow-sm h-100 p-3">
                <i class="bi bi-x-circle fs-4 icono-metrica"></i>
                <div class="display-6 fw-bold mt-2">{{ $conteos['cancelado'] ?? 0 }}</div>
                <div class="small texto-suave">Cancelados</div>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE RECORRIDOS REALIZADOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between border-bottom pb-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Recorridos realizados</h5>
                <p class="texto-suave small mb-0">
                    Del {{ \Carbon\Carbon::parse($filtros['desde'])->format('d/m/Y') }}
                    al {{ \Carbon\Carbon::parse($filtros['hasta'])->format('d/m/Y') }}.
                    Abre un recorrido para ver su trayecto en el mapa y la observación del conductor.
                </p>
            </div>
            <span class="etiqueta etiqueta-verde fs-6 px-3 py-2">{{ $recorridos->total() }} registros</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Código</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Zona</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Conductor</th>
                        <th scope="col">Horario real</th>
                        <th scope="col">Puntos GPS</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recorridos as $rec)
                        <tr>
                            <td>
                                <span class="fw-bold font-monospace text-primary">#REC-{{ str_pad($rec->id, 4, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $rec->fecha_ejecucion?->format('d/m/Y') }}</div>
                                <div class="small texto-suave">{{ $rec->programacion?->turno?->nombre ?? '—' }}</div>
                            </td>
                            <td><span class="etiqueta etiqueta-azul">{{ $rec->programacion?->zona?->nombre ?? '—' }}</span></td>
                            <td><span class="fw-bold text-dark">{{ $rec->programacion?->vehiculo?->placa ?? '—' }}</span></td>
                            <td>
                                <div class="fw-semibold">{{ $rec->conductor?->nombre_completo ?? '—' }}</div>
                                <div class="small texto-suave">
                                    {{ $rec->ayudantes->isEmpty() ? 'Sin ayudantes' : $rec->ayudantes->count().' '.\Illuminate\Support\Str::plural('ayudante', $rec->ayudantes->count()) }}
                                </div>
                            </td>
                            <td class="small fw-semibold text-nowrap">
                                {{ $rec->hora_inicio_real?->format('H:i') ?? '—' }}
                                –
                                {{ $rec->hora_fin_real?->format('H:i') ?? ($rec->estado === 'en_curso' ? 'en ruta' : '—') }}
                            </td>
                            <td>
                                @if ($rec->coordenadas_count > 0)
                                    <span class="small fw-semibold"><i class="bi bi-geo-alt text-success me-1"></i>{{ $rec->coordenadas_count }}</span>
                                @else
                                    <span class="small texto-suave">Sin GPS</span>
                                @endif
                            </td>
                            <td>@include('panel.recorridos._estado', ['estado' => $rec->estado])</td>
                            <td class="text-end">
                                <a href="{{ route('panel.recorridos.show', $rec) }}" class="btn btn-sm btn-outline-verde text-nowrap"
                                   title="Ver detalle y trayecto">
                                    <i class="bi bi-map me-1"></i> Ver
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 texto-suave">
                                <i class="bi bi-signpost-2 fs-3 d-block mb-1 text-muted"></i>
                                No hay recorridos realizados con estos filtros.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($recorridos->hasPages())
            <div class="mt-3">{{ $recorridos->links() }}</div>
        @endif
    </div>

@endsection
