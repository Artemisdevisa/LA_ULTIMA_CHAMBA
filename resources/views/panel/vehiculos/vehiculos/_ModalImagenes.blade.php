{{--
    Modal de imágenes de un vehículo: subir imágenes y elegir la principal.
    Se incluye una vez por cada vehículo de la página.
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
                <form method="POST" action="{{ route('panel.vehiculos.listado.imagenes.store', $vehiculo) }}"
                      enctype="multipart/form-data" class="row g-2 mb-4">
                    @csrf
                    <div class="col">
                        <input type="file" multiple accept="image/png, image/jpeg, image/webp"
                               class="form-control" name="imagenes[]" required>
                        <div class="form-text">Puedes elegir varias. Si no hay principal, la primera lo será.</div>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-verde">
                            <i class="bi bi-upload me-1"></i> Subir
                        </button>
                    </div>
                </form>

                {{-- Galería: la principal primero --}}
                <div class="row g-3">
                    @forelse ($vehiculo->imagenes->sortByDesc('es_perfil') as $imagen)
                        <div class="col-6 col-md-4">
                            <img src="{{ asset('storage/'.$imagen->imagen) }}" alt="Imagen de {{ $vehiculo->placa }}"
                                 class="imagen-galeria rounded {{ $imagen->es_perfil ? 'imagen-principal' : 'border' }}">

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                @if ($imagen->es_perfil)
                                    <span class="estado estado-activo">Principal</span>
                                @else
                                    <span class="estado estado-inactivo">No principal</span>

                                    <form method="POST" action="{{ route('panel.vehiculos.imagenes.principal', $imagen) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-neutro" title="Hacer principal">
                                            <i class="bi bi-star"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-12 text-center texto-suave py-3">
                            Este vehículo aún no tiene imágenes.
                        </div>
                    @endforelse
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cerrar</button>
            </div>

        </div>
    </div>
</div>
