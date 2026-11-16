{{--
    ==========================================================================================
    TABLAS DEL PANEL (DataTables)
    ==========================================================================================
    Se incluye una vez por pantalla con @include('panel._datatables') y deja disponible
    window.TablasPanel. Carga los listados por AJAX (JSON del controlador) y se encarga de
    crear, editar, eliminar y activar/desactivar registros con el modal de la pantalla.

    Uso típico (ver panel/vehiculos/marcas/Index.blade.php):

        const T = TablasPanel;
        T.iniciar({
            tabla: '#tablaMarcas',           // <table> donde se dibuja
            formulario: '#formularioMarca',  // <form> del modal (con _method y el campo id)
            modal: '#modalMarca',            // modal de Bootstrap
            botonNuevo: '#btnNuevaMarca',    // se quita si la función no puede "crear"
            campoId: 'marca_id',             // input oculto con el id en edición
            modulo: 'vehiculos-marcas',      // clave de permisos (Permiso::MODULOS)
            ruta: '...',                     // GET lista, POST crea, {ruta}/{id} actualiza
            tituloNuevo, tituloEditar, tituloEliminar,
            columnas: [...],                 // columnas de DataTables
            // opcionales: orden, busqueda, parametros(), erroresIniciales,
            //             alCargar, alAbrir, alAccion, alError, alRestaurar
        });

    Ayudas para las columnas: T.estado, T.imagen, T.fecha y T.acciones(conImagenes, conVer, modulo).
    Si hay una columna T.estado se agrega el filtro "Estado: Todos / Activos / Inactivos"
    (filtroEstado: false lo quita; T.agregarFiltroEstado(tabla, campo) lo pone en tablas propias).
    T.idioma tiene los textos en español para las pantallas que arman su propio DataTable.
    El estilo general de las tablas (encabezado, buscador, paginación) está en layouts/panel.
    ==========================================================================================
--}}
@pushOnce('estilos', 'tablas-panel-estilos')
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        /* Un poco más de aire en las filas de los listados */
        .tabla-panel th, .tabla-panel td { padding-top: .85rem; padding-bottom: .85rem; }
    </style>
@endPushOnce

@pushOnce('scripts', 'tablas-panel-scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
    <script>
        window.TablasPanel = (() => {
            /** Textos de DataTables en español (los mismos en todas las tablas del panel). */
            const idioma = {
                emptyTable: 'Aún no hay registros.', zeroRecords: 'Ningún registro coincide con la búsqueda.',
                search: 'Buscar:', lengthMenu: 'Mostrar _MENU_ registros',
                info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Mostrando 0 a 0 de 0 registros',
                infoFiltered: '(filtrados de _MAX_ registros)', loadingRecords: 'Cargando…', processing: 'Procesando…',
                paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' },
                aria: { orderable: 'Ordenar esta columna', orderableReverse: 'Invertir el orden' },
            };

            /** fetch con CSRF y JSON; si falla, lanza un Error con el mensaje para el usuario. */
            async function pedirJson(url, opciones = {}) {
                let respuesta;
                try {
                    respuesta = await fetch(url, {
                        ...opciones,
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    });
                } catch {
                    throw new Error('No hay conexión con el servidor. Inténtalo de nuevo.');
                }
                const datos = await respuesta.json().catch(() => ({}));
                if (!respuesta.ok) {
                    const mensaje = respuesta.status === 401 ? 'Tu sesión venció. Vuelve a iniciar sesión.'
                        : respuesta.status === 419 ? 'La sesión caducó. Recarga la página e inténtalo de nuevo.'
                        : datos.message || 'No se pudo completar la operación.';
                    const error = new Error(mensaje);
                    error.errores = datos.errors;
                    throw error;
                }
                return datos;
            }

            function avisarError(error) {
                Swal.fire({ icon: 'error', title: 'No se pudo completar la operación', text: error.message });
            }

            function exito(mensaje) {
                Swal.fire({ icon: 'success', title: mensaje, timer: 2200, showConfirmButton: false });
            }

            function imagen(valor, tipo) {
                if (tipo !== 'display') return valor || '';
                if (!valor) return 'Sin imagen';
                const foto = document.createElement('img');
                foto.src = valor;
                foto.alt = 'Imagen del registro';
                foto.loading = 'lazy';
                foto.width = 56;
                foto.height = 40;
                foto.className = 'rounded border';
                foto.style.objectFit = 'contain';
                return foto;
            }

            function estado(valor, tipo) {
                if (tipo !== 'display') return valor ? 'Activo' : 'Inactivo';
                return `<button type="button" data-accion="estado" title="Cambiar estado" class="estado ${valor ? 'estado-activo' : 'estado-inactivo'}">${valor ? 'Activo' : 'Inactivo'}</button>`;
            }

            /** Lo decide window.PERMISOS (ver resources/views/layouts/panel.blade.php). */
            function tienePermiso(modulo, accion) {
                return (window.PERMISOS ?? []).includes(`${modulo}.${accion}`);
            }

            /** Un botón de acción: si no tiene permiso, directamente no sale (mejor que uno gris sin explicar por qué). */
            function botonAccion(accion, icono, titulo, clase, permitido) {
                if (!permitido) return '';
                return `<button type="button" data-accion="${accion}" class="btn btn-sm ${clase}" title="${titulo}" aria-label="${titulo}"><i class="bi ${icono}"></i></button>`;
            }

            /**
             * Filtro "Estado: Todos / Activos / Inactivos" en la barra de la tabla, junto a "Mostrar N
             * registros". Filtra en el navegador por el campo indicado de cada fila (true/1 = activo).
             * iniciar() lo agrega solo en las tablas con columna T.estado; las pantallas que arman su
             * propio DataTable lo llaman directo: TablasPanel.agregarFiltroEstado(tabla, 'activo').
             */
            function agregarFiltroEstado(tabla, campo) {
                const nodoTabla = tabla.table().node();
                const contenedor = tabla.table().container();
                const cantidad = contenedor.querySelector('.dt-length');
                if (!cantidad || contenedor.querySelector('.filtro-estado')) return;

                const filtro = document.createElement('div');
                filtro.className = 'filtro-estado d-inline-flex align-items-center gap-2 ms-3';
                filtro.innerHTML = `
                    <label class="mb-0">Estado:</label>
                    <select class="form-select form-select-sm w-auto" aria-label="Filtrar por estado">
                        <option value="">Todos</option>
                        <option value="1">Activos</option>
                        <option value="0">Inactivos</option>
                    </select>`;
                cantidad.after(filtro);
                cantidad.parentElement.classList.add('d-flex', 'align-items-center', 'flex-wrap', 'gap-2');

                const selector = filtro.querySelector('select');
                DataTable.ext.search.push((ajustes, _texto, _indice, fila) => {
                    if (ajustes.nTable !== nodoTabla || selector.value === '') return true;
                    return Boolean(Number(fila?.[campo] ?? 0)) === (selector.value === '1');
                });
                selector.addEventListener('change', () => tabla.draw());
            }

            /** "modulo" es la clave de Permiso::MODULOS de esta pantalla; sin ella, no se oculta nada. */
            function acciones(conImagenes = false, conVer = false, modulo = null) {
                const puede = (accion) => !modulo || tienePermiso(modulo, accion);

                return (_valor, tipo) => tipo === 'display' ? `<div class="d-flex gap-2 justify-content-end">
                    ${conVer ? botonAccion('ver', 'bi-eye', 'Ver detalle', 'btn-outline-oscuro', true) : ''}
                    ${conImagenes ? botonAccion('imagenes', 'bi-images', 'Imágenes', 'btn-outline-oscuro', puede('editar')) : ''}
                    ${botonAccion('editar', 'bi-pencil', 'Editar', 'btn-outline-neutro', puede('editar'))}
                    ${botonAccion('eliminar', 'bi-trash', 'Eliminar', 'btn-outline-rojo', puede('eliminar'))}
                </div>` : '';
            }

            function iniciar(configuracion) {
                const formulario = document.querySelector(configuracion.formulario);
                const botonNuevo = document.querySelector(configuracion.botonNuevo);
                if (configuracion.modulo && !tienePermiso(configuracion.modulo, 'crear')) {
                    botonNuevo.remove();
                }
                const contenedorModal = document.querySelector(configuracion.modal);
                const modal = bootstrap.Modal.getOrCreateInstance(contenedorModal);
                const titulo = contenedorModal.querySelector('.modal-title');
                const errores = document.createElement('div');
                errores.className = 'alert alert-danger d-none';
                errores.setAttribute('role', 'alert');
                formulario.querySelector('.modal-body').prepend(errores);

                const tabla = new DataTable(configuracion.tabla, {
                    processing: true,
                    serverSide: false,
                    ajax: (_datos, responder) => {
                        pedirJson(configuracion.ruta + (configuracion.parametros?.() ?? '')).then((datos) => {
                            configuracion.alCargar?.(datos);
                            responder(datos);
                        }).catch((error) => {
                            responder({ data: [] });
                            avisarError(error);
                        });
                    },
                    order: configuracion.orden ?? [],
                    search: { search: configuracion.busqueda ?? '' },
                    language: idioma,
                    columns: configuracion.columnas,
                });

                // Filtro de estado automático si la tabla tiene columna T.estado
                // (filtroEstado: false lo apaga, p. ej. si la pantalla ya filtra el estado en el servidor)
                const columnaEstado = configuracion.columnas.find((columna) => columna.render === estado);
                if (columnaEstado && configuracion.filtroEstado !== false) {
                    agregarFiltroEstado(tabla, columnaEstado.data);
                }

                function limpiarErrores() {
                    errores.textContent = '';
                    errores.classList.add('d-none');
                    formulario.querySelectorAll('.is-valid, .is-invalid').forEach((campo) => {
                        campo.classList.remove('is-valid', 'is-invalid');
                        campo.removeAttribute('aria-invalid');
                    });
                }

                function abrir(fila = null) {
                    formulario.reset();
                    limpiarErrores();
                    formulario.action = fila?.actualizar_url ?? configuracion.ruta;
                    formulario.elements._method.value = fila ? 'PUT' : 'POST';
                    formulario.elements[configuracion.campoId].value = fila?.id ?? '';
                    titulo.textContent = fila ? configuracion.tituloEditar : configuracion.tituloNuevo;
                    for (const [nombre, valor] of Object.entries(fila ?? {})) {
                        const control = formulario.elements[nombre];
                        if (!control || control.type === 'file') continue;
                        // Un checkbox se marca con ".checked", no con ".value": si se le pone ".value" igual,
                        // queda con ese texto aunque el usuario lo desmarque o marque después con un clic,
                        // y al guardar se manda lo que decía antes, no lo que el usuario dejó marcado.
                        if (control.type === 'checkbox') {
                            control.checked = Boolean(valor);
                        } else {
                            control.value = typeof valor === 'boolean' ? Number(valor) : valor ?? '';
                        }
                    }
                    configuracion.alAbrir?.(fila, formulario);
                    modal.show();
                }

                botonNuevo.addEventListener('click', () => abrir());
                document.querySelector(configuracion.tabla).addEventListener('click', async (evento) => {
                    const boton = evento.target.closest('[data-accion]');
                    if (!boton || boton.disabled) return;
                    const fila = tabla.row(boton.closest('tr')).data();
                    if (!fila) return;
                    const accion = boton.dataset.accion;
                    if (accion === 'editar') return abrir(fila);
                    if (accion !== 'eliminar' && accion !== 'estado') return configuracion.alAccion?.(accion, fila);
                    if (accion === 'eliminar') {
                        const confirmar = await Swal.fire({
                            title: configuracion.tituloEliminar,
                            text: `Se eliminará ${fila.nombre || fila.placa}. Esta acción no se puede deshacer.`,
                            icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: '#DC2626',
                        });
                        if (!confirmar.isConfirmed) return;
                    }
                    boton.disabled = true;
                    try {
                        const datos = await pedirJson(accion === 'estado' ? fila.estado_url : fila.eliminar_url, { method: accion === 'estado' ? 'PATCH' : 'DELETE' });
                        tabla.ajax.reload(null, false);
                        // Si se hizo pero hay algo que revisar (p. ej. la persona está en un grupo), el aviso se queda hasta cerrarlo
                        if (datos.aviso) {
                            Swal.fire({ icon: 'warning', title: datos.message, text: datos.aviso });
                        } else {
                            exito(datos.message);
                        }
                    } catch (error) {
                        avisarError(error);
                    } finally {
                        boton.disabled = false;
                    }
                });

                formulario.addEventListener('submit', async (evento) => {
                    evento.preventDefault();
                    const boton = formulario.querySelector('[type="submit"]');
                    if (boton.disabled) return;
                    limpiarErrores();
                    boton.disabled = true;
                    try {
                        const datos = await pedirJson(formulario.action, { method: 'POST', body: new FormData(formulario) });
                        modal.hide();
                        tabla.ajax.reload(null, false);
                        exito(datos.message);
                    } catch (error) {
                        errores.textContent = error.errores ? Object.values(error.errores).flat().join(' ') : error.message;
                        errores.classList.remove('d-none');
                        configuracion.alError?.(error, formulario);
                    } finally {
                        boton.disabled = false;
                    }
                });

                if (configuracion.erroresIniciales?.length) {
                    const id = formulario.elements[configuracion.campoId].value;
                    formulario.action = id ? `${configuracion.ruta}/${id}` : configuracion.ruta;
                    formulario.elements._method.value = id ? 'PUT' : 'POST';
                    titulo.textContent = id ? configuracion.tituloEditar : configuracion.tituloNuevo;
                    errores.textContent = configuracion.erroresIniciales.join(' ');
                    errores.classList.remove('d-none');
                    configuracion.alRestaurar?.(formulario);
                    modal.show();
                }
                return { tabla, abrir, formulario };
            }

            return {
                iniciar, pedirJson, avisarError, exito, imagen, estado, acciones, tienePermiso, botonAccion, idioma, agregarFiltroEstado,
                // Fechas que llegan como { mostrar: '14/11/2026', ordenar: '2026-11-14...' }
                fecha: { _: 'mostrar', sort: 'ordenar', type: 'ordenar' },
            };
        })();
        @if (session('exito'))
            Swal.fire({ icon: 'success', title: @json(session('exito')), timer: 2200, showConfirmButton: false });
        @endif
        @if (session('error'))
            Swal.fire({ icon: 'error', title: @json(session('error')) });
        @endif
    </script>
@endPushOnce
