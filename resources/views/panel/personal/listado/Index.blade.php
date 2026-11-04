@extends('layouts.panel')

@section('title', 'Personal - RECOLECTA')
@section('greeting', 'Personal')
@section('role', 'Gestión del personal operativo')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@include('panel.vehiculos._DataTables')

@section('content')
    <div class="tarjeta shadow-sm p-3 mb-4 d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro"><i class="bi bi-arrow-left me-1"></i> Volver</a>
        <button type="button" class="btn btn-verde" id="btnNuevoPersonal"><i class="bi bi-plus-lg me-1"></i> Nuevo Personal</button>
    </div>

    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table id="tablaPersonal" class="table table-hover tabla-vehiculos align-middle w-100">
                <thead>
                    <tr>
                        <th scope="col">Personal</th>
                        <th scope="col">DNI</th>
                        <th scope="col">Función</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    @include('panel.personal.listado._Modal')

    {{-- Valida cada campo al salir de él con las reglas del servidor (DNI o correo repetidos, mayoría de edad, licencia...) --}}
    <x-validacion-en-vivo formulario="formularioPersonal"
                          :ruta="route('panel.personal.listado.validar-campo')"
                          :campos="['nombres', 'apellido_paterno', 'apellido_materno', 'dni', 'email', 'telefono', 'fecha_nacimiento', 'funcion_id', 'password', 'licencia', 'licencia_clase', 'licencia_categoria', 'direccion']"
                          campo-id="registro_id"
                          :dependencias="['funcion_id' => ['licencia', 'licencia_clase', 'licencia_categoria'], 'licencia_clase' => ['licencia_categoria']]" />

    {{-- Modal para ver el detalle de una persona: foto, datos, contratos y vacaciones --}}
    <x-modal-detalle id="modalPersonalVer" titulo="Detalle del personal" tamano="modal-lg">
        <div class="d-flex flex-column flex-sm-row gap-4 mb-4">
            <div class="flex-shrink-0">
                <img data-imagen="foto" alt="Foto de la persona" class="foto-personal-grande d-none">
                <span data-sin-imagen="foto" class="foto-personal-grande foto-vacia fs-1"><i class="bi bi-person"></i></span>
            </div>

            <div class="row g-3 align-content-start" style="flex: 1 1 0; min-width: 0;">
                <x-detalle-campo etiqueta="Nombre" campo="nombre" ancho="col-12" />
                <x-detalle-campo etiqueta="DNI" campo="dni" />
                <x-detalle-campo etiqueta="Función" campo="funcion" />
                <x-detalle-campo etiqueta="Correo" campo="correo" />
                <x-detalle-campo etiqueta="Nacimiento" campo="nacimiento" />
                <x-detalle-campo etiqueta="Licencia" campo="licencia" ancho="col-12" />
                <x-detalle-campo etiqueta="Dirección" campo="direccion" ancho="col-12" />
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <h6 class="fw-bold mb-2">Contratos</h6>
                <table class="table tabla-panel align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Inicio</th>
                            <th>Término</th>
                        </tr>
                    </thead>
                    <tbody data-lista="contratos">
                        <template>
                            <tr>
                                <td data-campo="tipo"></td>
                                <td data-campo="inicio"></td>
                                <td data-campo="termino"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p class="small texto-suave text-center mt-2 mb-0" data-vacio="contratos">Sin contratos registrados.</p>
            </div>

            <div class="col-12 col-md-6">
                <h6 class="fw-bold mb-2">Vacaciones</h6>
                <table class="table tabla-panel align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Año</th>
                            <th>Programados</th>
                            <th>Pendientes</th>
                        </tr>
                    </thead>
                    <tbody data-lista="vacaciones">
                        <template>
                            <tr>
                                <td data-campo="anio"></td>
                                <td data-campo="programados"></td>
                                <td data-campo="pendientes"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p class="small texto-suave text-center mt-2 mb-0" data-vacio="vacaciones">Sin vacaciones registradas.</p>
            </div>
        </div>
    </x-modal-detalle>

@endsection

@push('scripts')
    <script>
        let tablaPersonal;

        const selectFuncion = document.getElementById('persona_funcion_id');
        const grupoLicencia = document.getElementById('grupo_licencia');
        const selectClase = document.getElementById('persona_licencia_clase');
        const selectCategoria = document.getElementById('persona_licencia_categoria');
        const camposDeLicencia = [
            document.getElementById('persona_licencia'),
            selectClase,
            selectCategoria,
        ];
        const grupoPassword = document.getElementById('grupo_password');
        const campoPassword = document.getElementById('persona_password');

        /** Muestra la licencia (y la vuelve obligatoria) solo si la función elegida es Conductor. */
        function mostrarLicenciaSiEsConductor() {
            const opcion = selectFuncion.selectedOptions[0];
            const esConductor = Boolean(opcion) && 'conductor' in opcion.dataset;

            grupoLicencia.classList.toggle('d-none', !esConductor);
            camposDeLicencia.forEach((campo) => { campo.required = esConductor; });
        }

        /** La contraseña solo se pide (y es obligatoria al crear) si la función necesita cuenta de acceso. */
        function mostrarPasswordSiRequiereCuenta() {
            const opcion = selectFuncion.selectedOptions[0];
            const requiereCuenta = Boolean(opcion) && 'requiereCuenta' in opcion.dataset;
            const editando = document.getElementById('registro_id').value !== '';

            grupoPassword.classList.toggle('d-none', !requiereCuenta);
            campoPassword.required = requiereCuenta && !editando;
        }

        /** Qué vehículos permite cada licencia, por "clase-categoría": { 'A-I': '...', 'A-IIa': '...', 'B-I': '...' }. */
        const descripciones = @json(\App\Models\Personal::DESCRIPCIONES_DE_LICENCIA);
        const descripcionLicencia = document.getElementById('descripcion_licencia');

        /** La categoría se habilita solo después de elegir la clase, y muestra solo las de esa clase. */
        function filtrarCategoriasPorClase() {
            const clase = selectClase.value;

            selectCategoria.disabled = clase === '';
            selectCategoria.options[0].textContent = clase === '' ? 'Elige la clase' : 'Seleccione...';

            for (const opcion of selectCategoria.options) {
                if (opcion.value === '') {
                    continue;
                }
                const permitida = clase !== '' && opcion.dataset.clases.split(' ').includes(clase);
                opcion.hidden = !permitida;
                opcion.disabled = !permitida;
            }

            if (selectCategoria.selectedOptions[0]?.disabled) {
                selectCategoria.value = '';
            }

            mostrarDescripcionDeLaCategoria();
        }

        /** Explica debajo qué vehículos permite la clase y categoría elegidas. */
        function mostrarDescripcionDeLaCategoria() {
            descripcionLicencia.textContent = descripciones[selectClase.value + '-' + selectCategoria.value] ?? '';
        }

        selectFuncion.addEventListener('change', mostrarLicenciaSiEsConductor);
        selectFuncion.addEventListener('change', mostrarPasswordSiRequiereCuenta);
        selectClase.addEventListener('change', filtrarCategoriasPorClase);
        selectCategoria.addEventListener('change', mostrarDescripcionDeLaCategoria);
        mostrarLicenciaSiEsConductor();
        mostrarPasswordSiRequiereCuenta();
        filtrarCategoriasPorClase();

        const inputImagen = document.getElementById('persona_imagen');
        const inputImagenUrlActual = document.getElementById('persona_imagen_actual_url');
        const vistaPreviaFoto = document.getElementById('vista_previa_foto_personal');
        const iconoSinFoto = document.getElementById('icono_sin_foto_personal');
        const textoCajaFoto = document.getElementById('texto_caja_foto_personal');
        const RUTA_FOTO_PERSONAL = "{{ route('panel.personal.listado.foto', ['personal' => '__ID__']) }}";

        /** Muestra una foto en el recuadro (la elegida ahora, o la que ya tenía al editar). */
        function mostrarVistaPreviaFoto(url) {
            vistaPreviaFoto.src = url ?? '';
            vistaPreviaFoto.classList.toggle('d-none', !url);
            iconoSinFoto.classList.toggle('d-none', Boolean(url));
        }

        /** Al editar (ya existe la persona), la foto se sube sola apenas se elige, sin esperar a "Guardar". */
        function subirFotoAhora(idPersona, archivo) {
            textoCajaFoto.textContent = 'Subiendo...';

            const datosFoto = new FormData();
            datosFoto.append('imagen', archivo);

            fetch(RUTA_FOTO_PERSONAL.replace('__ID__', idPersona), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: datosFoto,
            })
                .then(async (respuesta) => {
                    const cuerpo = await respuesta.json();

                    if (!respuesta.ok) {
                        throw new Error(cuerpo.errors?.imagen?.[0] ?? 'No se pudo subir la foto.');
                    }

                    return cuerpo;
                })
                .then((cuerpo) => {
                    inputImagenUrlActual.value = cuerpo.url;
                    mostrarVistaPreviaFoto(cuerpo.url);
                    inputImagen.value = '';
                    tablaPersonal.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Foto actualizada correctamente.', timer: 1500, showConfirmButton: false });
                })
                .catch((error) => {
                    mostrarVistaPreviaFoto(inputImagenUrlActual.value || null);
                    Swal.fire({ icon: 'error', title: error.message });
                })
                .finally(() => {
                    textoCajaFoto.textContent = 'Haga clic para seleccionar una imagen';
                });
        }

        inputImagen.addEventListener('change', () => {
            const archivo = inputImagen.files[0];
            const demasiadoPesada = Boolean(archivo) && archivo.size > 2 * 1024 * 1024;

            if (demasiadoPesada) {
                inputImagen.value = '';
                document.getElementById('error_imagen').textContent = 'La foto pesa más de 2 MB. Elige una más liviana.';
                inputImagen.classList.add('is-invalid');

                return;
            }

            inputImagen.classList.remove('is-invalid');

            if (!archivo) {
                mostrarVistaPreviaFoto(inputImagenUrlActual.value || null);
                return;
            }

            mostrarVistaPreviaFoto(URL.createObjectURL(archivo));

            const idPersona = inputImagen.form.elements['registro_id'].value;
            if (idPersona) {
                subirFotoAhora(idPersona, archivo);
            }
        });

        /** Al editar, el modal rellena este campo oculto con la foto que ya tenía la persona. */
        inputImagenUrlActual.addEventListener('change', () => {
            inputImagen.value = '';
            mostrarVistaPreviaFoto(inputImagenUrlActual.value || null);
        });

        document.querySelectorAll('[data-validar-en-vivo]').forEach((campo) => {
            campo.addEventListener('input', () => {
                if (campo.id === 'persona_dni') {
                    campo.value = campo.value.replace(/\D/g, '');
                }
                if (campo.id === 'persona_licencia') {
                    campo.value = campo.value.toUpperCase();
                }
            });
        });

        /** Pinta en cada campo el primer error que mandó el servidor, sin recargar la página. */
        function mostrarErroresDeValidacion(formulario, errores) {
            formulario.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));

            Object.entries(errores).forEach(([campo, mensajes]) => {
                const control = formulario.elements[campo];
                if (!control) {
                    return;
                }

                control.classList.add('is-invalid');
                let retroalimentacion = control.parentElement.querySelector('.invalid-feedback');
                if (!retroalimentacion) {
                    retroalimentacion = document.createElement('div');
                    retroalimentacion.className = 'invalid-feedback';
                    control.parentElement.appendChild(retroalimentacion);
                }
                retroalimentacion.textContent = mensajes[0];
            });

            if (errores['imagen']) {
                const errorImg = document.getElementById('error_imagen');
                if (errorImg) {
                    errorImg.textContent = errores['imagen'][0];
                }
                inputImagen.classList.add('is-invalid');
            }
        }

        const formularioPersonal = document.getElementById('formularioPersonal');

        (() => {
            const T = TablasVehiculos;

            const ui = T.iniciar({
                tabla: '#tablaPersonal', formulario: '#formularioPersonal', modal: '#modalPersonal',
                botonNuevo: '#btnNuevoPersonal', campoId: 'registro_id', modulo: 'personal-listado',
                ruta: @json(route('panel.personal.listado.index')),
                tituloNuevo: 'Nuevo personal', tituloEditar: 'Editar personal', tituloEliminar: '¿Eliminar personal?',
                erroresIniciales: @json($errors->all()),
                orden: [[0, 'asc']],
                columnas: [
                    { data: 'nombre', render: (valor, tipo, fila) => {
                        if (tipo !== 'display') return valor;
                        const foto = fila.imagen_url
                            ? `<img src="${encodeURI(fila.imagen_url)}" alt="" class="foto-personal">`
                            : '<span class="foto-personal foto-vacia"><i class="bi bi-person"></i></span>';
                        return `<div class="d-flex align-items-center gap-2">${foto}<span class="fw-bold">${DataTable.render.text().display(valor)}</span></div>`;
                    } },
                    { data: 'dni', render: DataTable.render.text() },
                    { data: 'funcion_nombre', render: (valor, tipo) => tipo === 'display'
                        ? `<span class="estado estado-azul">${DataTable.render.text().display(valor)}</span>` : valor },
                    { data: 'email', render: DataTable.render.text(), className: 'texto-suave' },
                    { data: 'estado', render: T.estado },
                    { data: null, render: T.acciones(false, true, 'personal-listado'), orderable: false, searchable: false },
                ],
                alAbrir: (fila) => {
                    inputImagen.value = '';
                    inputImagen.classList.remove('is-invalid');
                    document.getElementById('error_imagen').textContent = '';
                    inputImagenUrlActual.value = fila?.imagen_url ?? '';
                    mostrarVistaPreviaFoto(fila?.imagen_url || null);
                    mostrarPasswordSiRequiereCuenta();
                    mostrarLicenciaSiEsConductor();
                    filtrarCategoriasPorClase();
                },
                alRestaurar: () => {
                    mostrarPasswordSiRequiereCuenta();
                    mostrarLicenciaSiEsConductor();
                    filtrarCategoriasPorClase();
                },
                alError: (error, formulario) => mostrarErroresDeValidacion(formulario, error.errores ?? {}),
                alAccion: (accion, fila) => {
                    if (accion !== 'ver') return;
                    const ventana = document.getElementById('modalPersonalVer');
                    llenarCampos(ventana, fila.detalle);
                    llenarImagenes(ventana, fila.detalle);
                    llenarListas(ventana, fila.detalle);
                    bootstrap.Modal.getOrCreateInstance(ventana).show();
                },
            });

            tablaPersonal = ui.tabla;
        })();
    </script>
@endpush
