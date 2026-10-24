@extends('layouts.panel')

@section('title', 'Vacaciones - RECOLECTA')
@section('greeting', 'Vacaciones')
@section('role', 'Vacaciones del personal nombrado y permanente')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevaVacacion"><i class="bi bi-plus-lg me-1"></i> Nuevas Vacaciones</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaVacaciones" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Personal</th>
                        <th scope="col">Año</th>
                        <th scope="col">Fecha solicitud</th>
                        <th scope="col">Periodo</th>
                        <th scope="col">Días solicitados</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Notas</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.personal.vacaciones._Modal')

    <x-modal-detalle id="modalVacacionVer" titulo="Detalle de las vacaciones">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Personal" campo="personal" ancho="col-12" />
            <x-detalle-campo etiqueta="Año" campo="anio" />
            <x-detalle-campo etiqueta="Estado" campo="estado_texto" />
            <x-detalle-campo etiqueta="Fecha de solicitud" campo="solicitud_texto" />
            <x-detalle-campo etiqueta="Periodo" campo="periodo" />
            <x-detalle-campo etiqueta="Días solicitados" campo="programados" />
            <x-detalle-campo etiqueta="Saldo del año tras esta solicitud" campo="pendientes" />
        </div>
    </x-modal-detalle>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasVehiculos;
            const MAXIMO_DIAS = {{ \App\Models\Vacacion::MAXIMO_DIAS_POR_ANIO }};
            let usoAnual = @json($usoAnual);
            const inputInicio = document.getElementById('vacacion_fecha_inicio');
            const inputFin = document.getElementById('vacacion_fecha_fin');
            const inputDias = document.getElementById('vacacion_dias_solicitados');
            const campoPersonal = document.getElementById('vacacion_personal_id');
            const nombrePersonal = document.getElementById('vacacion_personal_nombre');
            const inputAnio = document.getElementById('vacacion_anio');
            const campoId = document.getElementById('vacacion_id');
            const resumenDias = document.getElementById('resumen_dias');
            const textoInicial = resumenDias.textContent;

            const clasesEstado = { pendiente: 'estado-ambar', aprobado: 'estado-activo', rechazado: 'estado-rojo' };

            /** Solo aplica al crear: al editar no sabemos cuántos de esos días ya aprobados son del propio registro. */
            function diasYaUsados() {
                if (campoId.value !== '' || !campoPersonal.value || !inputAnio.value) return null;
                return (usoAnual[campoPersonal.value] ?? {})[inputAnio.value] ?? 0;
            }

            function calcularResumenDeDias() {
                const dias = parseInt(inputDias.value, 10);

                if (!inputInicio.value || !dias || dias < 1) {
                    inputFin.value = '';
                    resumenDias.textContent = textoInicial;
                    return;
                }

                const fin = new Date(`${inputInicio.value}T00:00:00`);
                fin.setDate(fin.getDate() + dias - 1);
                inputFin.value = fin.toISOString().slice(0, 10);

                const usados = diasYaUsados();

                if (usados !== null && usados + dias > MAXIMO_DIAS) {
                    resumenDias.textContent = `Esta persona ya tiene ${usados} de ${MAXIMO_DIAS} días aprobados ese año; esta solicitud de ${dias} días se pasaría del máximo.`;
                } else if (usados === null) {
                    resumenDias.textContent = `Termina el ${inputFin.value}.`;
                } else {
                    resumenDias.textContent = `Termina el ${inputFin.value} · Quedarían ${MAXIMO_DIAS - usados - dias} días si se aprueba.`;
                }
            }

            [inputInicio, inputAnio, campoPersonal].forEach((campo) => campo.addEventListener('change', calcularResumenDeDias));
            inputDias.addEventListener('input', calcularResumenDeDias);
            inputDias.addEventListener('change', calcularResumenDeDias);

            function acciones(_valor, tipo, fila) {
                if (tipo !== 'display') return '';
                const pendiente = fila.estado === 'pendiente';
                return `<div class="d-flex gap-2 justify-content-end align-items-center">
                    <button type="button" data-accion="ver" class="btn btn-sm btn-outline-oscuro" title="Ver detalle" aria-label="Ver detalle"><i class="bi bi-eye"></i></button>
                    ${pendiente ? `
                        <button type="button" data-accion="aprobar" class="btn btn-sm btn-outline-verde" title="Aprobar" aria-label="Aprobar vacaciones"><i class="bi bi-check-lg"></i></button>
                        <button type="button" data-accion="rechazar" class="btn btn-sm btn-outline-rojo" title="Rechazar" aria-label="Rechazar vacaciones"><i class="bi bi-x-lg"></i></button>
                        <button type="button" data-accion="editar" class="btn btn-sm btn-outline-neutro" title="Editar" aria-label="Editar registro"><i class="bi bi-pencil"></i></button>
                        <button type="button" data-accion="eliminar" class="btn btn-sm btn-outline-rojo" title="Eliminar" aria-label="Eliminar registro"><i class="bi bi-trash"></i></button>` : ''}
                </div>`;
            }

            const ui = T.iniciar({
                tabla: '#tablaVacaciones', formulario: '#formularioVacacion', modal: '#modalVacacion',
                botonNuevo: '#btnNuevaVacacion', campoId: 'vacacion_id',
                ruta: @json(route('panel.personal.vacaciones.index')),
                tituloNuevo: 'Nuevas vacaciones', tituloEditar: 'Editar vacaciones', tituloEliminar: '¿Eliminar vacaciones?',
                erroresIniciales: @json($errors->all()),
                orden: [[1, 'desc'], [2, 'desc']],
                columnas: [
                    { data: 'personal', render: DataTable.render.text(), className: 'fw-bold' },
                    { data: 'anio' },
                    { data: 'solicitud', render: T.fecha, className: 'text-nowrap' },
                    { data: 'periodo', render: DataTable.render.text(), className: 'text-nowrap' },
                    { data: 'programados' },
                    { data: 'estado', render: (valor, tipo, fila) => tipo === 'display'
                        ? `<span class="estado ${clasesEstado[valor] ?? 'estado-gris'}">${fila.estado_texto}</span>` : fila.estado_texto },
                    { data: 'notas_texto', render: DataTable.render.text() },
                    { data: null, render: acciones, orderable: false, searchable: false },
                ],
                alCargar: (datos) => {
                    usoAnual = datos.usoAnual ?? {};
                    calcularResumenDeDias();
                },
                alAbrir: (fila) => {
                    const editando = Boolean(fila);
                    // La persona solo se elige al crear: una solicitud editada conserva la suya
                    campoPersonal.disabled = editando;
                    nombrePersonal.disabled = editando;
                    campoPersonal.dispatchEvent(new Event('change'));
                    calcularResumenDeDias();
                },
                alRestaurar: () => {
                    campoPersonal.dispatchEvent(new Event('change'));
                    campoPersonal.disabled = campoId.value !== '';
                    nombrePersonal.disabled = campoId.value !== '';
                    calcularResumenDeDias();
                },
                alAccion: async (accion, fila) => {
                    if (accion === 'ver') {
                        const ventana = document.getElementById('modalVacacionVer');
                        llenarCampos(ventana, fila);
                        bootstrap.Modal.getOrCreateInstance(ventana).show();
                        return;
                    }

                    const aprobar = accion === 'aprobar';
                    const confirmar = await Swal.fire(aprobar ? {
                        title: '¿Aprobar vacaciones?',
                        text: `Se aprobará la solicitud de ${fila.programados} días para ${fila.personal} y se descontarán de su saldo disponible.`,
                        icon: 'question', confirmButtonText: 'Sí, aprobar', confirmButtonColor: '#16A34A',
                        showCancelButton: true, cancelButtonText: 'Cancelar',
                    } : {
                        title: '¿Rechazar vacaciones?',
                        text: `La solicitud de ${fila.personal} pasará a estado Rechazada sin descontar días.`,
                        icon: 'warning', confirmButtonText: 'Sí, rechazar', confirmButtonColor: '#DC2626',
                        showCancelButton: true, cancelButtonText: 'Cancelar',
                    });
                    if (!confirmar.isConfirmed) return;

                    try {
                        const datos = await T.pedirJson(aprobar ? fila.aprobar_url : fila.rechazar_url, { method: 'PATCH' });
                        ui.tabla.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: datos.message, timer: 2200, showConfirmButton: false });
                    } catch (error) {
                        T.avisarError(error);
                    }
                },
            });

            calcularResumenDeDias();
        })();
    </script>
@endpush
