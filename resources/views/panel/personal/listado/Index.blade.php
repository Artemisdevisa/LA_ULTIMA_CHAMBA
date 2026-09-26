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
                <form method="GET" action="{{ route('panel.personal.listado.index') }}">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                        <input type="text" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                               placeholder="Buscar por nombre o DNI">
                    </div>
                </form>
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

    {{-- ============ TABLA DE PERSONAL ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Personal</th>
                        <th scope="col">DNI</th>
                        <th scope="col">Función</th>
                        <th scope="col">Correo</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($personal as $persona)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($persona->urlImagen())
                                        <img src="{{ $persona->urlImagen() }}" alt="" class="foto-personal">
                                    @else
                                        <span class="foto-personal foto-vacia"><i class="bi bi-person"></i></span>
                                    @endif
                                    <span class="fw-bold">{{ $persona->nombre_completo }}</span>
                                </div>
                            </td>
                            <td>{{ $persona->dni }}</td>
                            <td><span class="etiqueta etiqueta-azul">{{ $persona->funcion->nombre }}</span></td>
                            <td class="texto-suave">{{ $persona->email }}</td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalPersonalVer" :registro="$persona->resumenParaDetalle()" />

                                    {{-- Solo los datos de la persona (sin las relaciones cargadas para el detalle). --}}
                                    <x-boton-editar modal="modalPersonal" :registro="$persona->attributesToArray()" />

                                    <x-boton-eliminar :ruta="route('panel.personal.listado.destroy', $persona)"
                                                      :nombre="$persona->nombre_completo" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">No hay personal registrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $personal->links() }}
    </div>

    {{-- Modal para crear y editar personal (con foto) --}}
    <x-modal-crear-editar id="modalPersonal" titulo="Nuevo personal" titulo-editar="Editar personal" tamano="modal-lg" archivos
                :accion="route('panel.personal.listado.store')"
                :base="route('panel.personal.listado.index')">

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label for="persona_nombres" class="form-label">Nombres</label>
                <input type="text" class="form-control @error('nombres') is-invalid @enderror"
                       id="persona_nombres" name="nombres" maxlength="150" value="{{ old('nombres') }}" required>
                @error('nombres')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="persona_apellido_paterno" class="form-label">Apellido paterno</label>
                <input type="text" class="form-control @error('apellido_paterno') is-invalid @enderror"
                       id="persona_apellido_paterno" name="apellido_paterno" maxlength="100" value="{{ old('apellido_paterno') }}" required>
                @error('apellido_paterno')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="persona_apellido_materno" class="form-label">Apellido materno</label>
                <input type="text" class="form-control @error('apellido_materno') is-invalid @enderror"
                       id="persona_apellido_materno" name="apellido_materno" maxlength="100" value="{{ old('apellido_materno') }}" required>
                @error('apellido_materno')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="persona_dni" class="form-label">DNI</label>
                <input type="text" class="form-control @error('dni') is-invalid @enderror"
                       id="persona_dni" name="dni" maxlength="8" inputmode="numeric" pattern="\d{8}"
                       data-validar-en-vivo value="{{ old('dni') }}" required>
                <div class="invalid-feedback">@error('dni'){{ $message }}@else El DNI debe tener 8 dígitos.@enderror</div>
            </div>

            <div class="col-12 col-md-6">
                <label for="persona_email" class="form-label">Correo electrónico</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror"
                       id="persona_email" name="email" maxlength="150" pattern="[^@\s]+@[^@\s]+\.[^@\s]+"
                       data-validar-en-vivo value="{{ old('email') }}" required>
                <div class="invalid-feedback">@error('email'){{ $message }}@else Escribe un correo válido, por ejemplo nombre@dominio.com.@enderror</div>
            </div>

            <div class="col-12 col-md-3">
                <label for="persona_fecha_nacimiento" class="form-label">Fecha de nacimiento</label>
                <input type="date" class="form-control @error('fecha_nacimiento') is-invalid @enderror"
                       id="persona_fecha_nacimiento" name="fecha_nacimiento" max="{{ now()->subYears(18)->toDateString() }}"
                       value="{{ old('fecha_nacimiento') }}" required>
                @error('fecha_nacimiento')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="persona_funcion_id" class="form-label">Función</label>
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

            {{-- La licencia (número, clase y categoría) solo se pide cuando la función elegida es Conductor. --}}
            <div class="col-12 col-md-9" id="grupo_licencia">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="persona_licencia" class="form-label">Número de licencia</label>
                        <input type="text" class="form-control @error('licencia') is-invalid @enderror"
                               id="persona_licencia" name="licencia" maxlength="9" pattern="[A-Z]\d{8}"
                               data-validar-en-vivo value="{{ old('licencia') }}">
                        <div class="invalid-feedback">@error('licencia'){{ $message }}@else Formato: una letra y 8 dígitos (ej. Q12345678).@enderror</div>
                    </div>

                    <div class="col-6 col-md-4">
                        <label for="persona_licencia_clase" class="form-label">Clase</label>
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
                        <label for="persona_licencia_categoria" class="form-label">Categoría</label>
                        <select class="form-select @error('licencia_categoria') is-invalid @enderror"
                                id="persona_licencia_categoria" name="licencia_categoria" disabled>
                            <option value="">Seleccione clase primero</option>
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
                <label for="persona_direccion" class="form-label">Dirección <span class="texto-suave fw-normal">(opcional)</span></label>
                <input type="text" class="form-control @error('direccion') is-invalid @enderror"
                       id="persona_direccion" name="direccion" maxlength="255" value="{{ old('direccion') }}">
                @error('direccion')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="persona_imagen" class="form-label">Foto <span class="texto-suave fw-normal">(opcional)</span></label>
                <input type="file" accept="image/jpeg,image/png,image/webp"
                       class="form-control @error('imagen') is-invalid @enderror"
                       id="persona_imagen" name="imagen">
                <div class="form-text">JPG, PNG o WEBP, máximo 2 MB. Al editar, si no eliges otra se conserva la actual.</div>
                <div class="invalid-feedback" id="error_imagen">@error('imagen'){{ $message }}@enderror</div>
            </div>
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver el detalle de una persona: foto, datos, contratos y vacaciones --}}
    <x-modal-detalle id="modalPersonalVer" titulo="Detalle del personal" tamano="modal-lg">
        <div class="d-flex flex-column flex-sm-row gap-4 mb-4">
            <div class="flex-shrink-0">
                <img data-imagen="foto" alt="Foto de la persona" class="foto-personal-grande d-none">
                <span data-sin-imagen="foto" class="foto-personal-grande foto-vacia fs-1"><i class="bi bi-person"></i></span>
            </div>

            <dl class="row mb-0 align-content-start" style="flex: 1 1 0; min-width: 0;">
                <dt class="col-sm-4">Nombre</dt>
                <dd class="col-sm-8" data-campo="nombre"></dd>

                <dt class="col-sm-4">DNI</dt>
                <dd class="col-sm-8" data-campo="dni"></dd>

                <dt class="col-sm-4">Función</dt>
                <dd class="col-sm-8" data-campo="funcion"></dd>

                <dt class="col-sm-4">Licencia</dt>
                <dd class="col-sm-8" data-campo="licencia"></dd>

                <dt class="col-sm-4">Correo</dt>
                <dd class="col-sm-8" data-campo="correo"></dd>

                <dt class="col-sm-4">Dirección</dt>
                <dd class="col-sm-8" data-campo="direccion"></dd>

                <dt class="col-sm-4">Nacimiento</dt>
                <dd class="col-sm-8" data-campo="nacimiento"></dd>
            </dl>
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
            selectCategoria.options[0].textContent = clase === '' ? 'Seleccione clase primero' : 'Seleccione...';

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
        inputImagen.addEventListener('change', () => {
            const archivo = inputImagen.files[0];
            const demasiadoPesada = Boolean(archivo) && archivo.size > 2 * 1024 * 1024;

            if (demasiadoPesada) {
                inputImagen.value = '';
                document.getElementById('error_imagen').textContent = 'La foto pesa más de 2 MB. Elige una más liviana.';
            }
            inputImagen.classList.toggle('is-invalid', demasiadoPesada);
        });

        document.querySelectorAll('[data-validar-en-vivo]').forEach((campo) => {
            campo.addEventListener('input', () => {
                if (campo.id === 'persona_dni') {
                    campo.value = campo.value.replace(/\D/g, '');
                }
                if (campo.id === 'persona_licencia') {
                    campo.value = campo.value.toUpperCase();
                }
                campo.classList.toggle('is-invalid', campo.value !== '' && !campo.checkValidity());
            });
        });
    </script>
@endpush
