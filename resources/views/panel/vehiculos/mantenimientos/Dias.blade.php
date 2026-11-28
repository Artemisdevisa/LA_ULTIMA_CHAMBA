@extends('layouts.panel')

@php
    $diaSemana = \App\Models\HorarioMantenimiento::DIAS[$horario->dia_semana];
@endphp

@section('title', 'Días de mantenimiento - RECOLECTA')
@section('greeting', $horario->mantenimiento->nombre.' – Días programados')
@section('role', $diaSemana.' / '.($horario->vehiculo?->nombre ?? ''))

@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.vehiculos.mantenimientos.horarios', $horario->mantenimiento) }}" class="btn btn-outline-neutro">
            <i class="bi bi-arrow-left me-1"></i> Volver a horarios
        </a>
        <button type="button" class="d-none" id="btnNuevoDia" aria-hidden="true"></button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaDias" class="table table-hover tabla-panel align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Observación</th>
                        <th scope="col">Imagen</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modalDia" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="formularioDia" class="modal-content" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <input type="hidden" name="dia_id" value="">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Actualizar día de mantenimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="fecha" class="form-label">Fecha</label>
                            <input type="date" class="form-control" id="fecha" name="fecha" disabled>
                        </div>

                        <div class="col-12">
                            <label for="observacion" class="form-label">Observación</label>
                            <textarea class="form-control" id="observacion" name="observacion" rows="3" maxlength="500"></textarea>
                        </div>

                        <div class="col-12">
                            <label for="imagen" class="form-label">Imagen</label>
                            <input type="file" class="form-control" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">JPG, PNG o WEBP de hasta 2 MB. Si no eliges una, se queda la actual.</div>
                            <input type="hidden" name="quitar_imagen" id="quitarImagen" value="0">
                            <div id="cajaImagenActual" class="position-relative d-inline-block mt-2 d-none">
                                <img id="imagenActual" src="" alt="Imagen actual del día" class="rounded border" style="max-height: 120px">
                                <button type="button" class="btn btn-sm btn-danger rounded-circle position-absolute top-0 end-0 translate-middle p-0 lh-1"
                                        style="width: 26px; height: 26px" title="Quitar imagen" aria-label="Quitar imagen"
                                        onclick="document.getElementById('quitarImagen').value = '1'; document.getElementById('cajaImagenActual').classList.add('d-none')">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="realizado" name="realizado" value="1">
                                <label class="form-check-label" for="realizado">Mantenimiento realizado</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-verde"><i class="bi bi-save me-1"></i> Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalImagenGrande" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="tituloImagenGrande">Imagen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="imagenGrande" src="" alt="Imagen del día de mantenimiento" class="img-fluid rounded" style="max-height: 75vh">
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
            const estados = {
                pendiente: ['Pendiente', 'text-bg-warning'],
                realizado: ['Realizado', 'text-bg-success'],
                no_realizado: ['No realizado', 'text-bg-danger'],
            };

            T.iniciar({
                tabla: '#tablaDias', formulario: '#formularioDia', modal: '#modalDia',
                botonNuevo: '#btnNuevoDia', campoId: 'dia_id',
                ruta: @json(route('panel.vehiculos.horarios-mantenimiento.dias', $horario)),
                tituloNuevo: 'Actualizar día de mantenimiento', tituloEditar: 'Actualizar día de mantenimiento',
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'fecha_tabla', render: T.fecha, className: 'fw-bold text-nowrap' },
                    { data: 'observacion_texto', render: DataTable.render.text() },
                    {
                        data: 'imagen_url', orderable: false, searchable: false,
                        render: (valor, tipo) => tipo === 'display' && valor
                            ? `<button type="button" data-accion="ver-imagen" class="btn p-0 border-0" title="Ver imagen en grande">${T.imagen(valor, tipo).outerHTML}</button>`
                            : T.imagen(valor, tipo),
                    },
                    {
                        data: 'estado',
                        render: (valor, tipo) => tipo === 'display' ? `<span class="badge ${estados[valor][1]}">${estados[valor][0]}</span>` : estados[valor][0],
                    },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (_v, tipo) => tipo === 'display' ? `<div class="d-flex gap-2 justify-content-end">${T.botonAccion('editar', 'bi-pencil', 'Editar', 'btn-outline-neutro', true)}</div>` : '',
                    },
                ],
                alAbrir: (fila) => {
                    document.getElementById('quitarImagen').value = '0';
                    document.getElementById('imagenActual').src = fila?.imagen_url ?? '';
                    document.getElementById('cajaImagenActual').classList.toggle('d-none', !fila?.imagen_url);
                },
                alAccion: (accion, fila) => {
                    if (accion !== 'ver-imagen') return;
                    document.getElementById('imagenGrande').src = fila.imagen_url;
                    document.getElementById('tituloImagenGrande').textContent = `Imagen del ${fila.fecha_tabla.mostrar}`;
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalImagenGrande')).show();
                },
            });
        })();
    </script>
@endpush
