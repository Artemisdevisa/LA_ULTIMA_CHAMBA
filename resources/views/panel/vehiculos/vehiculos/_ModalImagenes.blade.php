{{--
    Modal de imágenes de un vehículo: subir, elegir la principal y eliminar.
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
                    <input type="hidden" name="galeria" value="{{ $vehiculo->id }}">

                    @php($conErrores = old('galeria') == $vehiculo->id && $errors->imagenes->any())

                    <div class="col">
                        <input type="file" multiple accept="image/png, image/jpeg, image/webp" name="imagenes[]" required
                               class="form-control {{ $conErrores ? 'is-invalid' : '' }}">
                        @if ($conErrores)
                            <div class="invalid-feedback">{{ $errors->imagenes->first() }}</div>
                        @endif
                    </div>

                    <div class="col-auto">
                        <button type="submit" class="btn btn-verde">
                            <i class="bi bi-upload me-1"></i> Subir
                        </button>
                    </div>
                </form>

                {{-- Galería --}}
                <div class="row g-3">
                    @forelse ($vehiculo->imagenes->sortByDesc('es_perfil') as $imagen)
                        <div class="col-6 col-md-4">
                            <img src="{{ asset('storage/'.$imagen->imagen) }}" alt="Imagen de {{ $vehiculo->placa }}"
                                 class="imagen-galeria rounded {{ $imagen->es_perfil ? 'imagen-principal' : 'border' }}">

                            <div class="d-flex justify-content-between align-items-center mt-2">
                                @if ($imagen->es_perfil)
                                    <span class="etiqueta etiqueta-verde">Principal</span>
                                @else
                                    <form method="POST" action="{{ route('panel.vehiculos.imagenes.principal', $imagen) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-neutro">
                                            <i class="bi bi-star me-1"></i> Principal
                                        </button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('panel.vehiculos.imagenes.destroy', $imagen) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-rojo btn-eliminar-imagen" title="Eliminar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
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
