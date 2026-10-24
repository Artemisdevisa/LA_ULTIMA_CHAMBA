{{--
    Valida cada campo de un formulario mientras el usuario lo llena: al salir del campo y, en los
    campos de texto, poco después de dejar de escribir. Muestra el error en rojo (o un visto en verde)
    sin esperar a "Guardar". Las reglas son las del servidor: el controlador usa el trait ValidaCampos,
    así que nada se duplica en JavaScript. El guardado sigue validando todo por su cuenta.

    PROPIEDADES
        formulario  id del <form>.
        ruta        URL que valida un campo (la ruta de validarCampo del controlador, método POST).
        campos      names de los campos que se validan.
        campo-id    name del campo oculto con el id del registro al editar (para que un valor único
                    no choque consigo mismo). Opcional.

    USO
        <x-validacion-en-vivo formulario="formularioVehiculo"
                              :ruta="route('panel.vehiculos.listado.validar-campo')"
                              :campos="['placa', 'nombre']" campo-id="vehiculo_id" />
--}}
@props(['formulario', 'ruta', 'campos', 'campoId' => null])

@push('scripts')
    <script>
        (() => {
            const formulario = document.getElementById(@json($formulario));
            if (!formulario) return;

            const ruta = @json($ruta);
            const campos = @json($campos);
            const campoId = @json($campoId);
            const token = document.querySelector('meta[name="csrf-token"]')?.content;

            const versiones = {}; // última consulta de cada campo: se ignoran las respuestas atrasadas
            const esperas = {};

            function limpiar(control) {
                control.classList.remove('is-valid', 'is-invalid');
                control.removeAttribute('aria-invalid');
            }

            function marcar(control, valido, mensaje) {
                control.classList.toggle('is-valid', valido);
                control.classList.toggle('is-invalid', !valido);
                control.setAttribute('aria-invalid', String(!valido));

                let aviso = control.parentElement.querySelector(':scope > .invalid-feedback');
                if (!aviso) {
                    aviso = document.createElement('div');
                    aviso.className = 'invalid-feedback';
                    control.after(aviso);
                }
                aviso.textContent = mensaje ?? '';
            }

            async function validar(control, { ignorarVacio = false } = {}) {
                const campo = control.name;

                if (ignorarVacio && control.value.trim() === '') {
                    limpiar(control);
                    return;
                }

                const version = (versiones[campo] = (versiones[campo] ?? 0) + 1);

                try {
                    const respuesta = await fetch(ruta, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({
                            campo,
                            valor: control.value,
                            id: campoId ? (formulario.elements[campoId]?.value || null) : null,
                        }),
                    });

                    if (!respuesta.ok) throw new Error('No se pudo validar');

                    const resultado = await respuesta.json();
                    if (version === versiones[campo]) {
                        marcar(control, resultado.valido, resultado.mensaje);
                    }
                } catch (error) {
                    // Si falla la consulta no se marca nada: el servidor valida igual al guardar.
                    if (version === versiones[campo]) limpiar(control);
                }
            }

            const esValidable = (control) => control?.name && campos.includes(control.name) && !control.disabled && !control.readOnly;

            // Al salir del campo
            formulario.addEventListener('focusout', (evento) => {
                if (esValidable(evento.target)) {
                    clearTimeout(esperas[evento.target.name]);
                    validar(evento.target);
                }
            });

            // Al elegir una opción
            formulario.addEventListener('change', (evento) => {
                if (esValidable(evento.target) && evento.target.tagName === 'SELECT') {
                    limpiar(evento.target);
                    validar(evento.target);
                }
            });

            // Mientras escribe: espera a que haga una pausa y no marca como error un campo que aún está vacío
            formulario.addEventListener('input', (evento) => {
                const control = evento.target;
                if (!esValidable(control) || control.tagName === 'SELECT') return;

                // El valor cambió: la marca anterior ya no vale (evita ver un verde viejo mientras llega el nuevo veredicto)
                limpiar(control);
                versiones[control.name] = (versiones[control.name] ?? 0) + 1; // descarta respuestas de lo que ya no está escrito
                clearTimeout(esperas[control.name]);
                esperas[control.name] = setTimeout(() => validar(control, { ignorarVacio: true }), 500);
            });

            // Al abrir el formulario de nuevo (reset) se borran las marcas anteriores
            formulario.addEventListener('reset', () => {
                Object.keys(esperas).forEach((campo) => clearTimeout(esperas[campo]));
                Object.keys(versiones).forEach((campo) => { versiones[campo] += 1; });
                formulario.querySelectorAll('.is-valid, .is-invalid').forEach(limpiar);
            });
        })();
    </script>
@endpush
