@extends('layouts.panel')

@section('title', 'Horarios de mantenimiento - RECOLECTA')
@section('greeting', $mantenimiento->nombre.' / Horarios')
@section('role', 'Del '.$mantenimiento->fecha_inicio->format('d/m/Y').' al '.$mantenimiento->fecha_fin->format('d/m/Y'))

@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.vehiculos.mantenimientos') }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver a mantenimientos
        </a>
        <button type="button" class="btn btn-verde" id="btnNuevoHorario">
            <i class="bi bi-plus-lg me-1"></i> Agregar horario
        </button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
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
                        <th scope="col">Días</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.vehiculos.mantenimientos._ModalHorario')
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;

            T.iniciar({
                tabla: '#tablaHorarios', formulario: '#formularioHorario', modal: '#modalHorario',
                botonNuevo: '#btnNuevoHorario', campoId: 'horario_id',
                ruta: @json(route('panel.vehiculos.mantenimientos.horarios', $mantenimiento)),
                tituloNuevo: 'Registrar horario', tituloEditar: 'Editar horario',
                tituloEliminar: '¿Eliminar el horario y todos sus días generados?',
                orden: [[0, 'asc'], [4, 'asc']],
                columnas: [
                    { data: 'dia', render: T.fecha, className: 'fw-bold' },
                    { data: 'vehiculo', render: DataTable.render.text() },
                    { data: 'responsable', render: DataTable.render.text() },
                    { data: 'tipo_texto', render: DataTable.render.text() },
                    { data: 'hora_inicio', render: (valor, tipo, fila) => tipo === 'display' ? fila.inicio : valor, className: 'text-nowrap' },
                    { data: 'hora_fin', render: (valor, tipo, fila) => tipo === 'display' ? fila.fin : valor, className: 'text-nowrap' },
                    { data: 'dias_count', searchable: false },
                    { data: null, render: T.acciones(false, true), orderable: false, searchable: false },
                ],
                alAbrir: (fila) => {
                    const bloqueado = Boolean(fila?.bloqueado);
                    document.getElementById('camposHorario').disabled = bloqueado;
                    document.getElementById('btnGuardarHorario').disabled = bloqueado;
                    document.getElementById('avisoHorarioBloqueado').classList.toggle('d-none', !bloqueado);
                },
                alAccion: (accion, fila) => {
                    if (accion === 'ver') window.location.href = fila.dias_url;
                },
            });
        })();
    </script>
@endpush
