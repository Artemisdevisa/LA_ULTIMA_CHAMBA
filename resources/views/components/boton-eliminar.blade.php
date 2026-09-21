{{--
    Botón de eliminar con confirmación de SweetAlert.

    PROPIEDADES
        ruta    URL de la ruta destroy (se envía con método DELETE).
        nombre  Texto que se muestra en la pregunta ("Se eliminará ...").

    USO
        <x-boton-eliminar :ruta="route('...destroy', $modelo)" :nombre="$modelo->nombre" />
--}}
@props(['ruta', 'nombre'])

<form method="POST" action="{{ $ruta }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-rojo" title="Eliminar"
            data-eliminar data-nombre="{{ $nombre }}">
        <i class="bi bi-trash"></i>
    </button>
</form>

@pushOnce('estilos', 'sweetalert2-css')
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
@endPushOnce

@pushOnce('scripts', 'sweetalert2-js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
@endPushOnce

@pushOnce('scripts', 'confirmar-eliminacion')
    <script>
        document.querySelectorAll('[data-eliminar]').forEach((boton) => {
            boton.addEventListener('click', (evento) => {
                evento.preventDefault();

                Swal.fire({
                    title: '¿Eliminar?',
                    text: `Se eliminará "${boton.dataset.nombre}". Esta acción no se puede deshacer.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#DC2626',
                }).then((resultado) => {
                    if (resultado.isConfirmed) {
                        boton.closest('form').submit();
                    }
                });
            });
        });
    </script>
@endPushOnce
