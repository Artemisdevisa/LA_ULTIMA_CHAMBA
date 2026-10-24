@extends('layouts.panel')

@section('title', 'Personal - RECOLECTA')
@section('greeting', 'Personal')
@section('role', 'Gestión del personal operativo')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <x-buscador-en-vivo contenedor="tabla-personal" :accion="route('panel.personal.listado.index')"
                                    :valor="$busqueda" placeholder="Buscar por nombre o DNI" />
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>
                <button type="button" class="btn btn-verde" data-crear="modalPersonal">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Personal
                </button>
            </div>
        </div>
    </div>

    <div id="tabla-personal">
        @include('panel.personal.listado._tabla')
    </div>

    {{-- Modal para crear y editar personal (con foto) --}}
    <x-modal-crear-editar id="modalPersonal" titulo="Nuevo personal" titulo-editar="Editar personal" tamano="modal-xl" archivos
                :accion="route('panel.personal.listado.store')"
                :base="route('panel.personal.listado.index')">

        <div class="row g-3">
        <div class="col-12 col-md-8">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label for="persona_nombres" class="form-label">Nombres <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('nombres') is-invalid @enderror"
                       id="persona_nombres" name="nombres" maxlength="150" value="{{ old('nombres') }}" required>
                @error('nombres')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="persona_apellido_paterno" class="form-label">Apellido paterno <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('apellido_paterno') is-invalid @enderror"
                       id="persona_apellido_paterno" name="apellido_paterno" maxlength="100" value="{{ old('apellido_paterno') }}" required>
                @error('apellido_paterno')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="persona_apellido_materno" class="form-label">Apellido materno <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('apellido_materno') is-invalid @enderror"
                       id="persona_apellido_materno" name="apellido_materno" maxlength="100" value="{{ old('apellido_materno') }}" required>
                @error('apellido_materno')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="persona_dni" class="form-label">DNI <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('dni') is-invalid @enderror"
                       id="persona_dni" name="dni" maxlength="8" inputmode="numeric" pattern="\d{8}"
                       data-validar-en-vivo value="{{ old('dni') }}" required>
                <div class="invalid-feedback">@error('dni'){{ $message }}@else El DNI debe tener 8 dígitos.@enderror</div>
            </div>

            <div class="col-12 col-md-6">
                <label for="persona_email" class="form-label">Correo electrónico <span class="text-danger">*</span></label>
                <input type="email" class="form-control @error('email') is-invalid @enderror"
                       id="persona_email" name="email" maxlength="150" pattern="[^@\s]+@[^@\s]+\.[^@\s]+"
                       data-validar-en-vivo value="{{ old('email') }}" required>
                <div class="invalid-feedback">@error('email'){{ $message }}@else Escribe un correo válido, por ejemplo nombre@dominio.com.@enderror</div>
            </div>

            <div class="col-12 col-md-3">
                <label for="persona_telefono" class="form-label">Teléfono <span class="texto-suave fw-normal">(opcional)</span></label>
                <input type="text" class="form-control @error('telefono') is-invalid @enderror"
                       id="persona_telefono" name="telefono" maxlength="9" pattern="\d{9}" inputmode="numeric"
                       data-validar-en-vivo value="{{ old('telefono') }}">
                <div class="invalid-feedback">@error('telefono'){{ $message }}@else Debe tener 9 dígitos.@enderror</div>
            </div>

            <div class="col-12 col-md-4">
                <label for="persona_fecha_nacimiento" class="form-label">Fecha de nacimiento <span class="text-danger">*</span></label>
                <input type="date" class="form-control @error('fecha_nacimiento') is-invalid @enderror"
                       id="persona_fecha_nacimiento" name="fecha_nacimiento" max="{{ now()->subYears(18)->toDateString() }}"
                       value="{{ old('fecha_nacimiento') }}" required>
                @error('fecha_nacimiento')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="persona_funcion_id" class="form-label">Función <span class="text-danger">*</span></label>
                <select class="form-select @error('funcion_id') is-invalid @enderror"
                        id="persona_funcion_id" name="funcion_id" required>
                    <option value="">Seleccione...</option>
                    @foreach ($funciones as $funcion)
                        <option value="{{ $funcion->id }}"
                                @if ($funcion->nombre === 'Conductor') data-conductor @endif
                                @selected((string) old('funcion_id') === (string) $funcion->id)>
                            {{ $funcion->nombre }}
                        </option>
                    @endforeach
                </select>
                @error('funcion_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="persona_activo" class="form-label">Estado <span class="text-danger">*</span></label>
                <select class="form-select @error('activo') is-invalid @enderror" id="persona_activo" name="activo"
                        data-defecto="1" required>
                    <option value="1" @selected(old('activo', '1') === '1')>Activo</option>
                    <option value="0" @selected(old('activo') === '0')>Inactivo</option>
                </select>
                @error('activo')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="persona_password" class="form-label">Contraseña <span class="text-danger">*</span></label>
                <input type="password" class="form-control @error('password') is-invalid @enderror"
                       id="persona_password" name="password" minlength="6" autocomplete="new-password">
                <div class="form-text">Mínimo 6 caracteres. Al editar, déjala vacía para conservar la actual.</div>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- La licencia (número, clase y categoría) solo se pide cuando la función elegida es Conductor. --}}
            <div class="col-12 col-md-9" id="grupo_licencia">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="persona_licencia" class="form-label">Número de licencia <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('licencia') is-invalid @enderror"
                               id="persona_licencia" name="licencia" maxlength="9" pattern="[A-Z]\d{8}"
                               data-validar-en-vivo value="{{ old('licencia') }}">
                        <div class="invalid-feedback">@error('licencia'){{ $message }}@else Formato: una letra y 8 dígitos (ej. Q12345678).@enderror</div>
                    </div>

                    <div class="col-6 col-md-4">
                        <label for="persona_licencia_clase" class="form-label">Clase <span class="text-danger">*</span></label>
                        <select class="form-select @error('licencia_clase') is-invalid @enderror"
                                id="persona_licencia_clase" name="licencia_clase">
                            <option value="">Seleccione...</option>
                            @foreach (\App\Models\Personal::CLASES_DE_LICENCIA as $clase)
                                <option value="{{ $clase }}" @selected(old('licencia_clase') === $clase)>{{ $clase }}</option>
                            @endforeach
                        </select>
                        @error('licencia_clase')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6 col-md-4">
                        <label for="persona_licencia_categoria" class="form-label">Categoría <span class="text-danger">*</span></label>
                        <select class="form-select @error('licencia_categoria') is-invalid @enderror"
                                id="persona_licencia_categoria" name="licencia_categoria" disabled>
                            <option value="">Elige la clase</option>
                            {{-- data-clases dice en qué clases existe cada categoría (por ejemplo "A B"); el JS lo usa para filtrar. --}}
                            @foreach (\App\Models\Personal::CATEGORIAS_DE_LICENCIA as $categoria => $clases)
                                <option value="{{ $categoria }}" data-clases="{{ implode(' ', $clases) }}"
                                        @selected(old('licencia_categoria') === $categoria)>{{ $categoria }}</option>
                            @endforeach
                        </select>
                        @error('licencia_categoria')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <div class="form-text" id="descripcion_licencia"></div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <label for="persona_direccion" class="form-label">Dirección <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('direccion') is-invalid @enderror"
                       id="persona_direccion" name="direccion" maxlength="255" minlength="10" value="{{ old('direccion') }}" required>
                <div class="form-text">Dirección completa, mínimo 10 caracteres.</div>
                @error('direccion')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

        </div>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Foto de perfil <span class="text-danger">*</span></label>

            <input type="hidden" id="persona_imagen_actual_url" name="imagen_url">

            <label for="persona_imagen" id="caja_foto_personal"
                   class="d-flex flex-column align-items-center justify-content-center text-center rounded-3 border p-3"
                   style="cursor: pointer; background-color: var(--color-light-bg); min-height: 230px;">
                <img id="vista_previa_foto_personal" alt="" class="d-none rounded-3 mb-2"
                     style="max-width: 100%; max-height: 180px; object-fit: cover;">
                <i class="bi bi-image fs-1 texto-suave" id="icono_sin_foto_personal"></i>
                <div class="small texto-suave mt-2" id="texto_caja_foto_personal">Haga clic para seleccionar una imagen</div>
            </label>

            <input type="file" accept="image/jpeg,image/png,image/webp"
                   class="d-none @error('imagen') is-invalid @enderror" id="persona_imagen" name="imagen">
            <div class="form-text">JPG, PNG o WEBP, máximo 2 MB. Al editar, si no eliges otra se conserva la actual.</div>
            <div class="invalid-feedback d-block" id="error_imagen">@error('imagen'){{ $message }}@enderror</div>
        </div>
        </div>

    </x-modal-crear-editar>

    {{-- Valida cada campo al salir de él con las reglas del servidor (DNI o correo repetidos, mayoría de edad, licencia...) --}}
    <x-validacion-en-vivo formulario="#modalPersonal form"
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
        const selectFuncion = document.getElementById('persona_funcion_id');
        const grupoLicencia = document.getElementById('grupo_licencia');
        const selectClase = document.getElementById('persona_licencia_clase');
        const selectCategoria = document.getElementById('persona_licencia_categoria');
        const camposDeLicencia = [
            document.getElementById('persona_licencia'),
            selectClase,
            selectCategoria,
        ];

        /** Muestra la licencia (y la vuelve obligatoria) solo si la función elegida es Conductor. */
        function mostrarLicenciaSiEsConductor() {
            const opcion = selectFuncion.selectedOptions[0];
            const esConductor = Boolean(opcion) && 'conductor' in opcion.dataset;

            grupoLicencia.classList.toggle('d-none', !esConductor);
            camposDeLicencia.forEach((campo) => { campo.required = esConductor; });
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
        selectClase.addEventListener('change', filtrarCategoriasPorClase);
        selectCategoria.addEventListener('change', mostrarDescripcionDeLaCategoria);
        mostrarLicenciaSiEsConductor();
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

        const modalPersonalEl = document.getElementById('modalPersonal');
        const campoPassword = document.getElementById('persona_password');

        if (modalPersonalEl && campoPassword) {
            modalPersonalEl.addEventListener('show.bs.modal', () => {
                const editando = Boolean(document.querySelector('#modalPersonal form')?.elements['registro_id']?.value);
                campoPassword.required = !editando;
            });
        }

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

        const formularioPersonal = document.querySelector('#modalPersonal form');

        formularioPersonal.addEventListener('submit', (evento) => {
            evento.preventDefault();

            const botonGuardar = formularioPersonal.querySelector('button[type="submit"]');
            botonGuardar.disabled = true;

            fetch(formularioPersonal.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(formularioPersonal),
            })
                .then(async (respuesta) => {
                    // Si el servidor no responde JSON (por ejemplo una página de error), no se rompe el parseo.
                    const cuerpo = await respuesta.json().catch(() => null);

                    if (respuesta.status === 422) {
                        mostrarErroresDeValidacion(formularioPersonal, cuerpo?.errors ?? {});

                        if (!cuerpo) {
                            throw new Error('Revisa los campos marcados en rojo.');
                        }

                        return null;
                    }

                    if (!respuesta.ok) {
                        throw new Error(cuerpo?.message ?? 'No se pudo guardar. Intenta de nuevo.');
                    }

                    return cuerpo;
                })
                .then((cuerpo) => {
                    if (!cuerpo) {
                        return;
                    }

                    bootstrap.Modal.getInstance(document.getElementById('modalPersonal'))?.hide();

                    const buscador = document.querySelector('[data-buscador-en-vivo]');
                    if (buscador) {
                        buscarEnVivo(buscador);
                    }

                    Swal.fire({ icon: 'success', title: cuerpo.mensaje, timer: 1800, showConfirmButton: false });
                })
                .catch((error) => {
                    Swal.fire({ icon: 'error', title: error.message });
                })
                .finally(() => {
                    botonGuardar.disabled = false;
                });
        });
    </script>
@endpush
