@extends('layouts.panel')

@section('title', 'Imágenes del vehículo - RECOLECTA')
@section('greeting', 'Imágenes de '.$vehiculo->placa)
@section('role', $vehiculo->modelo->marca->nombre.' '.$vehiculo->modelo->nombre)

@push('estilos')
    <style>
        .etiqueta {
            display: inline-block;
            padding: .2rem .6rem;
            border-radius: 999px;
            font-size: .72rem;
            font-weight: 600;
            line-height: 1.4;
        }

        .etiqueta-verde {
            background-color: #DCFCE7;
            color: #15803D;
        }

        .imagen-galeria {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }

        .imagen-principal {
            outline: 3px solid #15803D;
        }
    </style>
@endpush

@section('content')

    {{-- ============ SUBIR IMÁGENES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="POST" action="{{ route('panel.vehiculos.listado.imagenes.store', $vehiculo) }}"
              enctype="multipart/form-data" class="row g-2 align-items-center">
            @csrf

            <div class="col-12 col-lg-6">
                <input type="file" multiple accept="image/png, image/jpeg, image/webp" name="imagenes[]" required
                       class="form-control @error('imagenes') is-invalid @enderror @error('imagenes.*') is-invalid @enderror">
                @error('imagenes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @error('imagenes.*')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-auto">
                <button type="submit" class="btn btn-verde">
                    <i class="bi bi-upload me-1"></i> Subir imágenes
                </button>
            </div>

            <div class="col-12 col-lg text-lg-end">
                <a href="{{ route('panel.vehiculos.listado') }}" class="btn btn-outline-neutro">
                    <i class="bi bi-arrow-left me-1"></i> Volver
                </a>
            </div>
        </form>
    </div>

    {{-- ============ GALERÍA ============ --}}
    <div class="row g-3">
        @forelse ($imagenes as $imagen)
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="tarjeta shadow-sm p-2 h-100">
                    <img src="{{ asset('storage/'.$imagen->imagen) }}" alt="Imagen de {{ $vehiculo->placa }}"
                         class="imagen-galeria rounded {{ $imagen->es_perfil ? 'imagen-principal' : '' }}">

                    <div class="d-flex justify-content-between align-items-center mt-2">
                        @if ($imagen->es_perfil)
                            <span class="etiqueta etiqueta-verde">Principal</span>
                        @else
                            <form method="POST" action="{{ route('panel.vehiculos.imagenes.principal', $imagen) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-neutro">
                                    <i class="bi bi-star me-1"></i> Hacer principal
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
            </div>
        @empty
            <div class="col-12">
                <div class="tarjeta shadow-sm p-4 text-center texto-suave">
                    Este vehículo aún no tiene imágenes.
                </div>
            </div>
        @endforelse
    </div>

@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.btn-eliminar-imagen').forEach((boton) => {
            boton.addEventListener('click', (evento) => {
                evento.preventDefault();

                Swal.fire({
                    title: '¿Eliminar imagen?',
                    text: 'Esta acción no se puede deshacer.',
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

        @if (session('exito'))
            Swal.fire({
                icon: 'success',
                title: @json(session('exito')),
                timer: 2200,
                showConfirmButton: false,
            });
        @endif
    </script>
@endpush
