@extends('layouts.panel')

@section('title', 'Horarios de mantenimiento - RECOLECTA')
@section('greeting', 'Mantenimiento')
@section('role', 'Horarios del mantenimiento '.$mantenimiento->nombre)

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel._datatables')

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('panel.dashboard') }}"><i class="bi bi-house"></i> Panel</a></li>
            <li class="breadcrumb-item"><a href="{{ route('panel.vehiculos.index') }}">Gestión de vehículos</a></li>
            <li class="breadcrumb-item"><a href="{{ route('panel.vehiculos.mantenimientos.index') }}">Mantenimiento</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $mantenimiento->nombre }}</li>
        </ol>
    </nav>

    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.vehiculos.mantenimientos.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevoHorario"><i class="bi bi-plus-lg me-1"></i> Agregar horario</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <h2 class="h5 fw-bold mb-1"><i class="bi bi-calendar-week me-2"></i>{{ $mantenimiento->nombre }} / Horarios</h2>
        <p class="texto-suave small mb-3">
            Del {{ $mantenimiento->fecha_inicio->format('d/m/Y') }} al {{ $mantenimiento->fecha_fin->format('d/m/Y') }}.
            Al guardar un horario se generan solos sus días dentro de estas fechas.
        </p>
        <div class="table-responsive">
            <table id="tablaHorarios" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Día</th>
                        <th scope="col">Vehículo</th>
                        <th scope="col">Responsable</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Hora de inicio</th>
                        <th scope="col">Hora de fin</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.vehiculos.mantenimiento._ModalHorario')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;

            function acciones(_valor, tipo, fila) {
                if (tipo !== 'display') return '';
                return `<div class="d-flex gap-2 justify-content-end">
                    <a href="${fila.dias_url}" class="btn btn-sm btn-outline-oscuro text-nowrap" title="Ver los días generados"><i class="bi bi-eye me-1"></i>Ver días (${fila.dias_count})</a>
                    ${T.botonAccion('editar', 'bi-pencil', 'Editar', 'btn-outline-neutro', true)}
                    ${T.botonAccion('eliminar', 'bi-trash', 'Eliminar', 'btn-outline-rojo', true)}
                </div>`;
            }

            T.iniciar({
                tabla: '#tablaHorarios', formulario: '#formularioHorario', modal: '#modalHorario',
                botonNuevo: '#btnNuevoHorario', campoId: 'horario_id',
                ruta: @json(route('panel.vehiculos.mantenimientos.horarios.index', $mantenimiento)),
                tituloNuevo: 'Registrar horario', tituloEditar: 'Editar horario', tituloEliminar: '¿Eliminar horario?',
                orden: [],
                columnas: [
                    { data: 'dia_semana', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'vehiculo', render: DataTable.render.text() },
                    { data: 'responsable', render: DataTable.render.text() },
                    { data: 'tipo_texto', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="etiqueta etiqueta-azul">${DataTable.render.text().display(valor)}</span>` : valor },
                    { data: 'hora_inicio' },
                    { data: 'hora_fin' },
                    { data: null, render: acciones, orderable: false, searchable: false },
                ],
            });
        })();
    </script>
@endpush
