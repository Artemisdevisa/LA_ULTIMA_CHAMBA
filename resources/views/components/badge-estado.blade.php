{{--
    Etiqueta de estado (activo/inactivo) en la que se hace clic para alternarla, sin recargar la página.

    PROPIEDADES
        ruta             URL de la ruta que alterna el estado (se envía con método PATCH).
        activo           Estado actual (true/false).
        textoActivo      Texto cuando está activo. Por defecto "Activo".
        textoInactivo    Texto cuando está inactivo. Por defecto "Inactivo".

    USO
        <x-badge-estado :ruta="route('...estado', $modelo)" :activo="$modelo->activo" />
--}}
@props(['ruta', 'activo', 'textoActivo' => 'Activo', 'textoInactivo' => 'Inactivo'])

<span class="estado {{ $activo ? 'estado-activo' : 'estado-inactivo' }} badge-estado" role="button" tabindex="0"
      style="cursor: pointer; user-select: none;"
      data-ruta-estado="{{ $ruta }}" data-texto-activo="{{ $textoActivo }}" data-texto-inactivo="{{ $textoInactivo }}"
      title="Clic para cambiar el estado">
    {{ $activo ? $textoActivo : $textoInactivo }}
</span>

@pushOnce('scripts', 'alternar-estado')
    <script>
        function alternarBadgeEstado(etiqueta) {
            if (etiqueta.dataset.cargando) {
                return;
            }
            etiqueta.dataset.cargando = '1';

            fetch(etiqueta.dataset.rutaEstado, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            })
                .then((respuesta) => respuesta.json())
                .then((datos) => {
                    // Si el servidor rechazó el cambio (por ejemplo, error de validación), se muestra su mensaje.
                    if (datos.activo === undefined) {
                        Swal.fire({ icon: 'error', title: 'No se pudo cambiar el estado.', text: datos.message ?? '' });
                        return;
                    }
                    etiqueta.textContent = datos.activo ? etiqueta.dataset.textoActivo : etiqueta.dataset.textoInactivo;
                    etiqueta.classList.toggle('estado-activo', datos.activo);
                    etiqueta.classList.toggle('estado-inactivo', !datos.activo);
                })
                .catch(() => {
                    Swal.fire({ icon: 'error', title: 'No se pudo cambiar el estado.' });
                })
                .finally(() => {
                    delete etiqueta.dataset.cargando;
                });
        }

        document.addEventListener('click', (evento) => {
            const etiqueta = evento.target.closest('.badge-estado');
            if (etiqueta) {
                alternarBadgeEstado(etiqueta);
            }
        });

        document.addEventListener('keydown', (evento) => {
            const etiqueta = evento.target.closest('.badge-estado');
            if (etiqueta && (evento.key === 'Enter' || evento.key === ' ')) {
                evento.preventDefault();
                alternarBadgeEstado(etiqueta);
            }
        });
    </script>
@endPushOnce
