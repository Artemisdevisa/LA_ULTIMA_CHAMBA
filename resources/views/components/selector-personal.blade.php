{{--
    Buscador de personal: se escribe el nombre y se elige de las sugerencias (sin DNI).
    El campo oculto personal_id guarda la persona elegida y dispara "change" al elegirla.

    PROPIEDADES
        prefijo        Prefijo de los ids de la página (por ejemplo "contrato" o "vacacion").
        opciones       Lista de ['id' => int, 'nombre' => string].
        etiqueta       Texto del label. Por defecto "Personal".
        requerido      Si es obligatorio elegir a alguien. Por defecto true. En "false" no lleva
                        asterisco ni el atributo required (para usarlo como filtro opcional).
        valorInicial   Id ya elegido al cargar la página (por ejemplo, un filtro activo).

    USO
        <x-selector-personal prefijo="vacacion" :opciones="$opciones" />
        <x-selector-personal prefijo="filtro" :opciones="$opciones" :requerido="false" :valor-inicial="$filtros['personal_id'] ?? null" />
--}}
@props(['prefijo', 'opciones', 'etiqueta' => 'Personal', 'requerido' => true, 'valorInicial' => null, 'ayuda' => true])

<div data-selector-personal data-prefijo="{{ $prefijo }}" data-opciones="{{ json_encode($opciones) }}">
    <label for="{{ $prefijo }}_personal_nombre" class="form-label">{{ $etiqueta }} @if ($requerido)<span class="text-danger">*</span>@endif</label>
    <div class="position-relative">
        <input type="text" class="form-control" id="{{ $prefijo }}_personal_nombre"
               autocomplete="off" data-bloquear-al-editar @if ($requerido) required @endif placeholder="Nombre o DNI...">
        <div class="lista-sugerencias d-none" id="{{ $prefijo }}_sugerencias_personal"></div>
    </div>
    @if ($ayuda)
        <div class="form-text">Escriba al menos 2 letras o el DNI para buscar.</div>
    @endif

    <input type="hidden" id="{{ $prefijo }}_personal_id" name="personal_id" value="{{ old('personal_id', $valorInicial) }}"
           class="@error('personal_id') is-invalid @enderror" data-bloquear-al-editar>
    @error('personal_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

@pushOnce('scripts', 'selector-personal')
    <script>
        document.querySelectorAll('[data-selector-personal]').forEach((selector) => {
            const opciones = JSON.parse(selector.dataset.opciones);
            const prefijo = selector.dataset.prefijo;
            const inputNombre = document.getElementById(`${prefijo}_personal_nombre`);
            const inputId = document.getElementById(`${prefijo}_personal_id`);
            const lista = document.getElementById(`${prefijo}_sugerencias_personal`);

            function etiqueta(opcion) {
                return `${opcion.nombre} - ${opcion.dni}`;
            }

            function ocultarSugerencias() {
                lista.classList.add('d-none');
                lista.innerHTML = '';
            }

            function elegir(opcion) {
                inputNombre.value = etiqueta(opcion);
                inputId.value = opcion.id;
                ocultarSugerencias();
                inputId.dispatchEvent(new Event('change'));
            }

            inputNombre.addEventListener('input', () => {
                inputId.value = '';

                const texto = inputNombre.value.trim().toLowerCase();
                const coincidencias = texto.length < 2 ? [] : opciones.filter((opcion) => etiqueta(opcion).toLowerCase().includes(texto));

                if (coincidencias.length === 0) {
                    ocultarSugerencias();
                    return;
                }

                lista.innerHTML = '';
                coincidencias.forEach((opcion) => {
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.textContent = etiqueta(opcion);
                    boton.addEventListener('mousedown', (evento) => {
                        evento.preventDefault();
                        elegir(opcion);
                    });
                    lista.appendChild(boton);
                });
                lista.classList.remove('d-none');
            });

            inputNombre.addEventListener('blur', ocultarSugerencias);

            /** Al rellenar o limpiar el modal, el nombre visible sigue al id guardado. */
            inputId.addEventListener('change', () => {
                const opcion = opciones.find((item) => String(item.id) === inputId.value);
                inputNombre.value = opcion ? etiqueta(opcion) : '';
            });

            /** Si la página ya carga con un valor (por ejemplo, un filtro activo), muestra su nombre. */
            if (inputId.value) {
                inputId.dispatchEvent(new Event('change'));
            }
        });
    </script>
@endPushOnce
