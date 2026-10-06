@extends('layouts.panel')

@section('title', 'Funciones - RECOLECTA')
@section('greeting', 'Funciones o Tipo de personal')
@section('role', 'Gestión de funciones del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <a href="{{ route('panel.personal.index') }}" class="btn btn-outline-neutro">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
            
            {{--Modal para crear una nueva función--}}
            <button type="button" class="btn btn-verde" data-crear="modalFuncion">
                <i class="bi bi-plus-lg me-1"></i> Nueva Función
            </button>

        </div>
    </div>

    {{-- ============ TABLA DE FUNCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Personal</th>
                        <th scope="col">Creación</th>
                        <th scope="col">Actualización</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Creada</th>
                        <th scope="col">Actualizada</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($funciones as $funcion)
                        <tr>
                            <td class="fw-bold">{{ $funcion->nombre }}</td>

                            <td>{{ $funcion->descripcion ?? '—' }}</td>

                            <td>
                                @if ($funcion->es_predefinida)
                                    <span class="estado estado-azul">Predefinida</span>
                                @else
                                    <span class="estado estado-gris">Personalizada</span>
                                @endif
                            </td>

                            <td>{{ $funcion->personal_count }}</td>

                            <td class="text-center text-nowrap">
                                <div class="fw-bold">{{ $funcion->created_at?->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $funcion->created_at?->format('H:i') }}</small>
                            </td>

                            <td class="text-center text-nowrap">
                                <div class="fw-bold">{{ $funcion->updated_at?->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $funcion->updated_at?->format('H:i') }}</small>
                            </td>

                            <td>
                                <x-badge-estado :ruta="route('panel.personal.funciones.estado', $funcion)" :activo="$funcion->activo" />
                            </td>

                            <td class="texto-suave">{{ $funcion->created_at->format('d/m/Y') }}</td>

                            <td class="texto-suave">{{ $funcion->updated_at->format('d/m/Y') }}</td>

                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalFuncionVer" :registro="[
                                        'nombre' => $funcion->nombre,
                                        'descripcion' => $funcion->descripcion ?? '—',
                                        'tipo' => $funcion->es_predefinida ? 'Predefinida' : 'Personalizada',
                                        'personal' => $funcion->personal_count,
                                        'creada' => $funcion->created_at->translatedFormat('l d \d\e F, Y'),
                                        'actualizada' => $funcion->updated_at->translatedFormat('l d \d\e F, Y'),
                                    ]" />

                                    <x-boton-editar modal="modalFuncion" :registro="$funcion" />

                                    <x-boton-eliminar :ruta="route('panel.personal.funciones.destroy', $funcion)" :nombre="$funcion->nombre" />

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center texto-suave py-4">
                                Aún no hay funciones registradas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal para crear una nueva función --}}
    <x-modal-crear-editar id="modalFuncion" titulo="Nueva función" titulo-editar="Editar función"
                :accion="route('panel.personal.funciones.store')"
                :base="route('panel.personal.funciones.index')">

        <input type="hidden" id="es_predefinida" name="es_predefinida">

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                id="nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}" required>
            @error('nombre')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text d-none" id="aviso_predefinida">Las funciones predefinidas no se pueden renombrar.</div>
        </div>

        <div class="mb-0">
            <label for="descripcion" class="form-label">Descripción <span class="texto-suave fw-normal">(opcional)</span></label>
            <textarea class="form-control @error('descripcion') is-invalid @enderror"
                    id="descripcion" name="descripcion" rows="3" maxlength="255">{{ old('descripcion') }}</textarea>
            @error('descripcion')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-check form-switch mt-3">
            <input class="form-check-input" type="checkbox" role="switch" id="requiere_cuenta"
                   name="requiere_cuenta" value="1" data-defecto="0">
            <label class="form-check-label" for="requiere_cuenta">¿El personal con esta función necesita cuenta de acceso?</label>
        </div>

    </x-modal-crear-editar>
    
    {{-- Modal para ver los detalles de una función --}}
    <x-modal-detalle id="modalFuncionVer" titulo="Detalle de la función">
        <div class="row g-3">
            <x-detalle-campo etiqueta="Nombre" campo="nombre" />
            <x-detalle-campo etiqueta="Tipo" campo="tipo" />
            <x-detalle-campo etiqueta="Descripción" campo="descripcion" ancho="col-12" />
            <x-detalle-campo etiqueta="Personal asignado" campo="personal" />
            <x-detalle-campo etiqueta="Creada el" campo="creada" />
            <x-detalle-campo etiqueta="Actualizada el" campo="actualizada" ancho="col-12" />
        </div>
    </x-modal-detalle>




@endsection

@push('scripts')
    <script>
        const marcaPredefinida = document.getElementById('es_predefinida');
        const campoNombre = document.getElementById('nombre');
        const avisoPredefinida = document.getElementById('aviso_predefinida');

        marcaPredefinida.addEventListener('change', () => {
            const esPredefinida = marcaPredefinida.value === 'true' || marcaPredefinida.value === '1';

            campoNombre.readOnly = esPredefinida;
            avisoPredefinida.classList.toggle('d-none', !esPredefinida);
        });
    </script>
@endpush
