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
                    <th scope="col">Estado</th>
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
                            <x-badge-estado :ruta="route('panel.personal.listado.estado', $persona)" :activo="$persona->activo" />
                        </td>
                        <td>
                            <div class="d-flex gap-2 justify-content-end">
                                <x-boton-ver modal="modalPersonalVer" :registro="$persona->resumenParaDetalle()" />

                                {{-- Solo los datos de la persona (sin las relaciones cargadas para el detalle). --}}
                                <x-boton-editar modal="modalPersonal" :registro="array_merge($persona->attributesToArray(), [
                                    'activo' => (int) $persona->activo,
                                    'imagen_url' => $persona->urlImagen(),
                                ])" />

                                <x-boton-eliminar :ruta="route('panel.personal.listado.destroy', $persona)"
                                                  :nombre="$persona->nombre_completo" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center texto-suave py-4">No hay personal registrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $personal->links() }}
</div>
