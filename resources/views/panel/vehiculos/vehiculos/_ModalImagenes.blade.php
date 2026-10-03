{{--
    Modal de imágenes de un vehículo: subir imágenes, elegir la principal y eliminar.
    Se incluye una vez por cada vehículo de la página. Todo funciona en vivo (sin recargar
    la página), con peticiones a los mismos endpoints que antes usaba el formulario clásico.
--}}
<div class="modal fade" id="modalImagenes{{ $vehiculo->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Imágenes de {{ $vehiculo->placa }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">

                {{-- Subir imágenes --}}
                <form class="row g-2 mb-4 formulario-subir-imagenes"
                      data-accion="{{ route('panel.vehiculos.listado.imagenes.store', $vehiculo) }}"
                      data-galeria="galeria-imagenes-{{ $vehiculo->id }}">
                    <div class="col">
                        <input type="file" multiple accept="image/png, image/jpeg, image/webp"
                               class="form-control" name="imagenes[]" required>
                        <div class="form-text">Puedes elegir varias, máximo 2 MB cada una. Si no hay principal, la primera lo será.</div>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-verde">
                            <i class="bi bi-upload me-1"></i> Subir
                        </button>
                    </div>
                </form>

                {{-- Galería: la principal primero --}}
                <div class="row g-3" id="galeria-imagenes-{{ $vehiculo->id }}">
                    @forelse ($vehiculo->imagenes->sortByDesc('es_perfil') as $imagen)
                        @include('panel.vehiculos.vehiculos._tarjetaImagen', ['imagen' => [
                            'id' => $imagen->id,
                            'url' => asset('storage/'.$imagen->imagen),
                            'es_perfil' => $imagen->es_perfil,
                        ]])
                    @empty
                        <p class="col-12 text-center texto-suave py-3 mensaje-sin-imagenes">
                            Este vehículo aún no tiene imágenes.
                        </p>
                    @endforelse
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cerrar</button>
            </div>

        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            const RUTA_IMAGEN_PRINCIPAL = "{{ route('panel.vehiculos.imagenes.principal', ['imagen' => '__ID__']) }}";
            const RUTA_IMAGEN_ELIMINAR = "{{ route('panel.vehiculos.imagenes.destroy', ['imagen' => '__ID__']) }}";
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

            function tarjetaImagenHtml(imagen) {
                const boton = imagen.es_perfil
                    ? ''
                    : `<button type="button" class="btn btn-sm btn-outline-neutro btn-hacer-principal" data-id="${imagen.id}" title="Hacer principal">
                           <i class="bi bi-star"></i>
                       </button>`;

                return `
                    <div class="col-6 col-md-4" data-imagen-id="${imagen.id}">
                        <img src="${imagen.url}" alt="Imagen del vehículo"
                             class="imagen-galeria rounded ${imagen.es_perfil ? 'imagen-principal' : 'border'}">
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span class="estado ${imagen.es_perfil ? 'estado-activo' : 'estado-inactivo'}">
                                ${imagen.es_perfil ? 'Principal' : 'No principal'}
                            </span>
                            <div class="d-flex gap-1">
                                ${boton}
                                <button type="button" class="btn btn-sm btn-outline-rojo btn-eliminar-imagen" data-id="${imagen.id}" title="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }

            // Actualiza cada tarjeta en su lugar (sin reordenar) y quita las que ya no existen,
            // para que la imagen no "salte" de posición al marcarla como principal.
            function actualizarGaleria(contenedor, imagenes) {
                if (imagenes.length === 0) {
                    contenedor.innerHTML = '<p class="col-12 text-center texto-suave py-3 mensaje-sin-imagenes">Este vehículo aún no tiene imágenes.</p>';
                    return;
                }

                const idsVigentes = new Set(imagenes.map((imagen) => String(imagen.id)));
                contenedor.querySelectorAll('[data-imagen-id]').forEach((tarjeta) => {
                    if (!idsVigentes.has(tarjeta.dataset.imagenId)) {
                        tarjeta.remove();
                    }
                });

                imagenes.forEach((imagen) => {
                    const tarjetaActual = contenedor.querySelector(`[data-imagen-id="${imagen.id}"]`);

                    if (tarjetaActual) {
                        tarjetaActual.outerHTML = tarjetaImagenHtml(imagen);
                    } else {
                        contenedor.insertAdjacentHTML('beforeend', tarjetaImagenHtml(imagen));
                    }
                });
            }

            // La miniatura en la tabla de listado no se entera sola de los cambios del modal.
            function actualizarMiniatura(vehiculoId, principal) {
                const celda = document.getElementById(`miniatura-vehiculo-${vehiculoId}`);
                if (!celda) {
                    return;
                }

                celda.innerHTML = principal
                    ? `<img src="${principal.url}" alt="Vehículo" class="imagen-vehiculo rounded border">`
                    : '<span class="texto-suave"><i class="bi bi-image fs-4"></i></span>';
            }

            function peticionJson(url, metodo) {
                return fetch(url, {
                    method: metodo,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                }).then((respuesta) => respuesta.json());
            }

            // Subir imágenes
            document.querySelectorAll('.formulario-subir-imagenes').forEach((formulario) => {
                const input = formulario.querySelector('input[type=file]');

                input.addEventListener('change', () => {
                    const demasiadoPesada = [...input.files].some((archivo) => archivo.size > 2 * 1024 * 1024);

                    if (demasiadoPesada) {
                        Swal.fire({ icon: 'error', title: 'Una o más imágenes pesan más de 2 MB. Elige archivos más livianos.' });
                        input.value = '';
                    }
                });

                formulario.addEventListener('submit', (evento) => {
                    evento.preventDefault();

                    const datosFormulario = new FormData(formulario);
                    datosFormulario.append('_token', CSRF_TOKEN);
                    const contenedor = document.getElementById(formulario.dataset.galeria);

                    fetch(formulario.dataset.accion, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: datosFormulario,
                    })
                        .then(async (respuesta) => {
                            const datos = await respuesta.json();

                            if (!respuesta.ok) {
                                const primerError = Object.values(datos.errors ?? {})[0]?.[0] ?? 'No se pudieron subir las imágenes.';
                                throw new Error(primerError);
                            }

                            return datos;
                        })
                        .then((datos) => {
                            // Al subir, el servidor solo manda las imágenes nuevas: se agregan
                            // a las que ya había (sin tocarlas), no hace falta reconstruir todo.
                            contenedor.querySelectorAll('.mensaje-sin-imagenes').forEach((mensaje) => mensaje.remove());
                            datos.imagenes.forEach((imagen) => {
                                contenedor.insertAdjacentHTML('beforeend', tarjetaImagenHtml(imagen));
                            });

                            const nuevaPrincipal = datos.imagenes.find((imagen) => imagen.es_perfil);
                            if (nuevaPrincipal) {
                                actualizarMiniatura(contenedor.id.replace('galeria-imagenes-', ''), nuevaPrincipal);
                            }

                            formulario.reset();
                            Swal.fire({ icon: 'success', title: 'Imágenes subidas correctamente.', timer: 1800, showConfirmButton: false });
                        })
                        .catch((error) => {
                            Swal.fire({ icon: 'error', title: error.message });
                        });
                });
            });

            // Hacer principal / eliminar (delegado, funciona también con tarjetas nuevas)
            document.addEventListener('click', (evento) => {
                const botonPrincipal = evento.target.closest('.btn-hacer-principal');
                const botonEliminar = evento.target.closest('.btn-eliminar-imagen');

                if (botonPrincipal) {
                    const contenedor = botonPrincipal.closest('.row[id^="galeria-imagenes-"]');

                    peticionJson(RUTA_IMAGEN_PRINCIPAL.replace('__ID__', botonPrincipal.dataset.id), 'PATCH')
                        .then((datos) => {
                            actualizarGaleria(contenedor, datos.imagenes);
                            actualizarMiniatura(contenedor.id.replace('galeria-imagenes-', ''), datos.imagenes.find((imagen) => imagen.es_perfil));
                        });
                }

                if (botonEliminar) {
                    const contenedor = botonEliminar.closest('.row[id^="galeria-imagenes-"]');

                    Swal.fire({
                        title: '¿Eliminar imagen?',
                        text: 'Esta acción no se puede deshacer.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, eliminar',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#DC2626',
                    }).then((resultado) => {
                        if (!resultado.isConfirmed) {
                            return;
                        }

                        peticionJson(RUTA_IMAGEN_ELIMINAR.replace('__ID__', botonEliminar.dataset.id), 'DELETE')
                            .then((datos) => {
                                actualizarGaleria(contenedor, datos.imagenes);
                                actualizarMiniatura(contenedor.id.replace('galeria-imagenes-', ''), datos.imagenes.find((imagen) => imagen.es_perfil));
                            });
                    });
                }
            });
        </script>
    @endpush
@endonce
