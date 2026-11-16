@extends('layouts.panel')

@section('title', 'Vacaciones - RECOLECTA')
@section('greeting', 'Vacaciones')
@section('role', 'Vacaciones del personal nombrado y permanente')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel._datatables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevaVacacion"><i class="bi bi-plus-lg me-1"></i> Nuevas Vacaciones</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaVacaciones" class="table table-hover tabla-panel align-middle w-100">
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
            <x-detalle-campo etiqueta="Días disponibles del año (ya descontadas las aprobadas)" campo="saldo_anio" />
            <x-detalle-campo etiqueta="Notas" campo="notas_texto" ancho="col-12" />
        </div>
    </x-modal-detalle>
@endsection

@push('scripts')
    <script>
        (() => {
            const T = TablasPanel;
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

            const clasesEstado = { pendiente: 'estado-ambar', aprobado: 'estado-activo', rechazado: 'estado-rojo', anulado: 'estado-gris' };

            /** 2026-11-25 → 25/11/2026, el mismo formato que la tabla. */
            const formatoFecha = (iso) => iso.split('-').reverse().join('/');

            /**
             * Días ya aprobados de esa persona ese año. Sirve también al editar: solo se editan solicitudes
             * pendientes, y esas todavía no cuentan en lo aprobado.
             */
            function diasYaUsados() {
                if (!campoPersonal.value || !inputAnio.value) return null;
                return Number((usoAnual[campoPersonal.value] ?? {})[inputAnio.value] ?? 0);
            }

            function calcularResumenDeDias() {
                const dias = parseInt(inputDias.value, 10);

                if (!inputInicio.value || !dias || dias < 1) {
                    inputFin.value = '';
                    resumenDias.textContent = textoInicial;
                    return;
                }

                // Se calcula en UTC para que la zona horaria del navegador no corra la fecha un día
                const fin = new Date(`${inputInicio.value}T00:00:00Z`);
                fin.setUTCDate(fin.getUTCDate() + dias - 1);
                inputFin.value = fin.toISOString().slice(0, 10);

                const usados = diasYaUsados();
                const terminaTexto = `Termina el ${formatoFecha(inputFin.value)}`;

                if (inputAnio.value && !inputFin.value.startsWith(inputAnio.value)) {
                    resumenDias.textContent = `${terminaTexto}: se pasa de ${inputAnio.value}. Deben terminar dentro del mismo año.`;
                } else if (usados !== null && usados + dias > MAXIMO_DIAS) {
                    resumenDias.textContent = `Esta persona ya tiene ${usados} de ${MAXIMO_DIAS} días aprobados ese año; esta solicitud de ${dias} días se pasaría del máximo.`;
                } else if (usados === null) {
                    resumenDias.textContent = `${terminaTexto}.`;
                } else {
                    resumenDias.textContent = `${terminaTexto} · Quedarían ${MAXIMO_DIAS - usados - dias} días si se aprueba.`;
                }
            }

            [inputInicio, inputAnio, campoPersonal].forEach((campo) => campo.addEventListener('change', calcularResumenDeDias));
            inputDias.addEventListener('input', calcularResumenDeDias);
            inputDias.addEventListener('change', calcularResumenDeDias);

            function acciones(_valor, tipo, fila) {
                if (tipo !== 'display') return '';
                const pendiente = fila.estado === 'pendiente';
                const puedeEditar = T.tienePermiso('personal-vacaciones', 'editar');
                const puedeEliminar = T.tienePermiso('personal-vacaciones', 'eliminar');
                // Rechazar (oscuro, con círculo) y Eliminar (rojo, papelera) se distinguen a simple vista
                return `<div class="d-flex gap-2 justify-content-end align-items-center">
                    <button type="button" data-accion="ver" class="btn btn-sm btn-outline-oscuro" title="Ver detalle" aria-label="Ver detalle"><i class="bi bi-eye"></i></button>
                    ${pendiente ? `
                        ${T.botonAccion('aprobar', 'bi-check-lg', 'Aprobar', 'btn-outline-verde', puedeEditar)}
                        ${T.botonAccion('rechazar', 'bi-x-circle', 'Rechazar', 'btn-outline-oscuro', puedeEditar)}
                        ${T.botonAccion('editar', 'bi-pencil', 'Editar', 'btn-outline-neutro', puedeEditar)}
                        ${T.botonAccion('eliminar', 'bi-trash', 'Eliminar', 'btn-outline-rojo', puedeEliminar)}` : ''}
                    ${fila.se_puede_devolver ? T.botonAccion('devolver', 'bi-arrow-counterclockwise', 'Devolver días (retorna antes)', 'btn-outline-neutro', puedeEditar) : ''}
                </div>`;
            }

            const HOY = @json(now()->toDateString());
            const texto = (valor) => DataTable.render.text().display(String(valor ?? ''));
            const diasEntre = (desde, hasta) => Math.round((Date.parse(`${hasta}T00:00:00Z`) - Date.parse(`${desde}T00:00:00Z`)) / 86400000);

            /**
             * La persona vuelve antes: se elige la fecha de retorno (de hoy al último día) y el motivo. Se devuelven
             * los días desde el retorno hasta el fin; si vuelve el primer día o antes de empezar, se anulan completas.
             */
            async function devolverDias(fila) {
                const porDefecto = fila.fecha_inicio > HOY ? fila.fecha_inicio : HOY;

                const resultado = await Swal.fire({
                    title: 'Devolver días de vacaciones',
                    html: `<div class="text-start">
                        <p class="small mb-3"><strong>${texto(fila.personal)}</strong><br>${texto(fila.periodo)} · ${fila.programados} días</p>
                        <label class="form-label small mb-1" for="devolverRetorno">Fecha en que vuelve a trabajar</label>
                        <input type="date" id="devolverRetorno" class="form-control mb-1" min="${HOY}" max="${fila.fecha_fin}" value="${porDefecto}">
                        <div class="small fw-semibold mb-3" id="devolverResumen"></div>
                        <label class="form-label small mb-1" for="devolverMotivo">Motivo</label>
                        <input type="text" id="devolverMotivo" class="form-control" maxlength="200" placeholder="Ej.: lo llamaron por falta de personal">
                    </div>`,
                    icon: 'question', showCancelButton: true,
                    confirmButtonText: 'Devolver días', cancelButtonText: 'Cancelar', confirmButtonColor: '#16A34A',
                    didOpen: () => {
                        const retorno = document.getElementById('devolverRetorno');
                        const resumen = document.getElementById('devolverResumen');
                        const actualizar = () => {
                            if (!retorno.value || retorno.value < HOY || retorno.value > fila.fecha_fin) {
                                resumen.textContent = `Elige una fecha entre hoy y el ${formatoFecha(fila.fecha_fin)}.`;
                            } else if (retorno.value <= fila.fecha_inicio) {
                                resumen.textContent = `No llega a tomarlas: se anulan completas y vuelven los ${fila.programados} días.`;
                            } else {
                                const devueltos = diasEntre(retorno.value, fila.fecha_fin) + 1;
                                resumen.textContent = `Se devuelven ${devueltos} días · quedan ${fila.programados - devueltos} tomados (hasta el día anterior al retorno).`;
                            }
                        };
                        retorno.addEventListener('input', actualizar);
                        actualizar();
                    },
                    preConfirm: () => {
                        const retorno = document.getElementById('devolverRetorno').value;
                        const motivo = document.getElementById('devolverMotivo').value.trim();
                        if (!retorno || retorno < HOY || retorno > fila.fecha_fin) {
                            Swal.showValidationMessage(`La fecha de retorno debe estar entre hoy y el ${formatoFecha(fila.fecha_fin)}.`);
                            return false;
                        }
                        if (motivo.length < 3) {
                            Swal.showValidationMessage('Indica el motivo (al menos 3 caracteres).');
                            return false;
                        }
                        return { retorno, motivo };
                    },
                });
                if (!resultado.isConfirmed) return;

                // PATCH con datos: se envía como POST con _method (PHP no lee el cuerpo de un PATCH con FormData)
                const cuerpo = new FormData();
                cuerpo.append('_method', 'PATCH');
                cuerpo.append('fecha_retorno', resultado.value.retorno);
                cuerpo.append('motivo', resultado.value.motivo);

                try {
                    const datos = await T.pedirJson(fila.devolver_url, { method: 'POST', body: cuerpo });
                    ui.tabla.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: datos.message, timer: 3000, showConfirmButton: false });
                } catch (error) {
                    Swal.fire({ icon: 'error', title: 'No se pudieron devolver los días', text: error.errores ? Object.values(error.errores).flat().join(' ') : error.message });
                }
            }

            const ui = T.iniciar({
                tabla: '#tablaVacaciones', formulario: '#formularioVacacion', modal: '#modalVacacion',
                botonNuevo: '#btnNuevaVacacion', campoId: 'vacacion_id', modulo: 'personal-vacaciones',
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

                    const confirmaciones = {
                        aprobar: {
                            url: fila.aprobar_url, title: '¿Aprobar vacaciones?',
                            text: `Se aprobará la solicitud de ${fila.programados} días para ${fila.personal} y se descontarán de su saldo disponible.`,
                            icon: 'question', confirmButtonText: 'Sí, aprobar', confirmButtonColor: '#16A34A',
                        },
                        rechazar: {
                            url: fila.rechazar_url, title: '¿Rechazar vacaciones?',
                            text: `La solicitud de ${fila.personal} pasará a estado Rechazado sin descontar días.`,
                            icon: 'warning', confirmButtonText: 'Sí, rechazar', confirmButtonColor: '#DC2626',
                        },
                    };
                    if (accion === 'devolver') return devolverDias(fila);
                    const { url, ...opciones } = confirmaciones[accion] ?? {};
                    if (!url) return;

                    const confirmar = await Swal.fire({ ...opciones, showCancelButton: true, cancelButtonText: 'Cancelar' });
                    if (!confirmar.isConfirmed) return;

                    try {
                        const datos = await T.pedirJson(url, { method: 'PATCH' });
                        ui.tabla.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: datos.message, timer: 2200, showConfirmButton: false });
                    } catch (error) {
                        T.avisarError(error);
                    }
                },
            });

            // Filtro "Estado" junto a "Mostrar N registros", para ver de una vez las pendientes
            const filtroEstado = document.createElement('div');
            filtroEstado.className = 'd-inline-flex align-items-center gap-2 ms-3';
            filtroEstado.innerHTML = `
                <label class="mb-0" for="filtroEstadoVacacion">Estado:</label>
                <select id="filtroEstadoVacacion" class="form-select form-select-sm w-auto">
                    <option value="">Todos</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="aprobado">Aprobado</option>
                    <option value="rechazado">Rechazado</option>
                    <option value="anulado">Anulado</option>
                </select>`;
            ui.tabla.table().container().querySelector('.dt-length')?.after(filtroEstado);
            const selectorEstado = filtroEstado.querySelector('select');
            DataTable.ext.search.push((ajustes, _texto, _indice, fila) => ajustes.nTable !== ui.tabla.table().node()
                || selectorEstado.value === '' || fila.estado === selectorEstado.value);
            selectorEstado.addEventListener('change', () => ui.tabla.draw());

            calcularResumenDeDias();
        })();
    </script>
@endpush
