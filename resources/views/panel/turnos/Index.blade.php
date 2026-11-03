@extends('layouts.panel')

@section('title', 'Turnos - RECOLECTA')
@section('greeting', 'Turnos')
@section('role', 'Gestión de turnos de trabajo del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-end">
        <button type="button" class="btn btn-verde" id="btnNuevoTurno"><i class="bi bi-plus-lg me-1"></i> Nuevo Turno</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaTurnos" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Turno</th>
                        <th scope="col">Hora Inicio</th>
                        <th scope="col">Hora Fin</th>
                        <th scope="col">Horario</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.turnos._Modal')

    <x-modal-detalle id="modalTurnoVer" titulo="Detalle del Turno">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Nombre" campo="nombre" ancho="col-12" />
            <x-detalle-campo etiqueta="Hora de Inicio" campo="hora_inicio" />
            <x-detalle-campo etiqueta="Hora de Fin" campo="hora_fin" />
            <x-detalle-campo etiqueta="Horario" campo="horario" ancho="col-12" />
            <x-detalle-campo etiqueta="Descripción" campo="descripcion_texto" ancho="col-12" />
            <x-detalle-campo etiqueta="Creado el" campo="creado_en" />
            <x-detalle-campo etiqueta="Actualizado el" campo="actualizado_en" />
        </div>
    </x-modal-detalle>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;
            const texto = DataTable.render.text();

            T.iniciar({
                tabla: '#tablaTurnos', formulario: '#formularioTurno', modal: '#modalTurno',
                botonNuevo: '#btnNuevoTurno', campoId: 'turno_id', modulo: 'turnos',
                ruta: @json(route('panel.turnos.index')),
                tituloNuevo: 'Nuevo Turno', tituloEditar: 'Editar Turno', tituloEliminar: '¿Eliminar turno?',
                erroresIniciales: @json($errors->all()),
                orden: [[1, 'asc']],
                columnas: [
                    { data: 'nombre', className: 'fw-bold', render: (valor, tipo) => tipo === 'display'
                        ? `<div class="d-flex align-items-center gap-2"><span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light text-primary" style="width: 32px; height: 32px;"><i class="bi bi-clock"></i></span><span class="fw-bold">${texto.display(valor)}</span></div>`
                        : valor },
                    { data: 'hora_inicio', render: (valor, tipo) => tipo === 'display' ? `<span class="badge bg-light text-dark border">${valor}</span>` : valor },
                    { data: 'hora_fin', render: (valor, tipo) => tipo === 'display' ? `<span class="badge bg-light text-dark border">${valor}</span>` : valor },
                    { data: 'horario', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="etiqueta etiqueta-azul"><i class="bi bi-clock-history me-1"></i>${valor}</span>` : valor },
                    { data: 'descripcion', render: (valor, tipo) => tipo === 'display' ? (valor ? texto.display(valor) : '—') : valor },
                    { data: null, render: T.acciones(false, true, 'turnos'), orderable: false, searchable: false },
                ],
                alAccion: (accion, fila) => {
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalTurnoVer');
                    llenarCampos(ventana, fila);
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });
        })();
    </script>
@endpush
