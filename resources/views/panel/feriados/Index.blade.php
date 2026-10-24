@extends('layouts.panel')

@section('title', 'Feriados - RECOLECTA')
@section('greeting', 'Feriados')
@section('role', 'Días feriados que afectan la programación de rutas')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <form method="GET" action="{{ route('panel.feriados.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                    <input type="text" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                           placeholder="Buscar por descripción">
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <select class="form-select" name="anio" onchange="this.form.submit()" aria-label="Año">
                    <option value="0" @selected($anio === 0)>Todos los años</option>
                    @foreach ($anios as $opcion)
                        <option value="{{ $opcion }}" @selected($anio === $opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <button type="button" class="btn btn-outline-neutro" id="botonCargarFeriados">
                    <i class="bi bi-cloud-arrow-down me-1"></i> Cargar Feriados
                </button>
                <button type="button" class="btn btn-verde" data-crear="modalFeriado">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Feriado
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('panel.feriados.cargar') }}" id="formularioCargarFeriados" class="d-none">
            @csrf
            <input type="hidden" name="anio" id="anioParaCargar">
        </form>
    </div>

    {{-- ============ TABLA DE FERIADOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Día</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($feriados as $feriado)
                        <tr>
                            <td>
                                <span class="fw-bold">{{ $feriado->fecha->format('d/m/Y') }}</span>
                            </td>
                            <td class="text-capitalize">{{ $feriado->fecha->locale('es')->dayName }}</td>
                            <td>{{ $feriado->descripcion }}</td>
                            <td>
                                <x-badge-estado :ruta="route('panel.feriados.estado', $feriado)" :activo="$feriado->activo" />
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-editar modal="modalFeriado" :registro="[
                                        'id' => $feriado->id,
                                        'fecha' => $feriado->fecha->format('Y-m-d'),
                                        'descripcion' => $feriado->descripcion,
                                        'activo' => $feriado->activo,
                                    ]" />

                                    <x-boton-eliminar :ruta="route('panel.feriados.destroy', $feriado)"
                                                      :nombre="$feriado->descripcion.' ('.$feriado->fecha->format('d/m/Y').')'" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center texto-suave py-4">
                                No hay feriados registrados{{ $anio ? " en {$anio}" : '' }}.
                                Usa «Cargar Feriados» para traer los del año actual.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($feriados->hasPages())
        <div class="mt-4">
            {{ $feriados->links() }}
        </div>
    @endif

    {{-- Modal para crear y editar feriado --}}
    <x-modal-crear-editar id="modalFeriado" titulo="Nuevo Feriado" titulo-editar="Editar Feriado"
                          :accion="route('panel.feriados.store')"
                          :base="route('panel.feriados.index')">

        <div class="mb-3">
            <label for="fecha" class="form-label">Fecha <span class="text-danger">*</span></label>
            <input type="date" class="form-control @error('fecha') is-invalid @enderror"
                   id="fecha" name="fecha" value="{{ old('fecha') }}" required>
            @error('fecha')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('descripcion') is-invalid @enderror"
                   id="descripcion" name="descripcion" maxlength="150" value="{{ old('descripcion') }}"
                   placeholder="Ej. Fiestas Patrias" required>
            @error('descripcion')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="feriado_activo"
                       name="activo" value="1" data-defecto="1"
                       @checked(old('_modal') === 'modalFeriado' ? old('activo') : true)>
                <label class="form-check-label" for="feriado_activo">Feriado activo</label>
            </div>
            <div class="form-text">Los feriados inactivos no se consideran en las validaciones de la programación.</div>
        </div>

    </x-modal-crear-editar>

@endsection

@push('scripts')
    <script>
        // La etiqueta de estado cambia sin recargar, así que el registro del botón editar puede estar
        // desactualizado: antes de abrir el modal se le pone el estado que muestra la fila.
        document.addEventListener('click', (evento) => {
            const botonEditar = evento.target.closest('[data-editar="modalFeriado"]');
            const etiqueta = botonEditar?.closest('tr')?.querySelector('.badge-estado');
            if (!botonEditar || !etiqueta) return;

            const registro = JSON.parse(botonEditar.dataset.registro);
            registro.activo = etiqueta.classList.contains('estado-activo');
            botonEditar.dataset.registro = JSON.stringify(registro);
        }, true);

        // Se puede cargar cualquier año: desde el pasado hasta 10 años adelante. Por defecto, el año que se está viendo
        // (o el actual, si ese ya pasó).
        document.getElementById('botonCargarFeriados')?.addEventListener('click', () => {
            const anioActual = {{ now()->year }};
            const anioEnPantalla = {{ $anio }};
            const opciones = {};
            for (let anio = anioActual - 1; anio <= anioActual + 10; anio++) {
                opciones[anio] = String(anio);
            }

            Swal.fire({
                title: 'Cargar feriados',
                text: 'Elige el año. Se agregarán los feriados nacionales; los que ya existan no se modifican.',
                icon: 'question',
                input: 'select',
                inputOptions: opciones,
                inputValue: String(anioEnPantalla >= anioActual - 1 && anioEnPantalla <= anioActual + 10 ? anioEnPantalla : anioActual),
                showCancelButton: true,
                confirmButtonText: 'Cargar',
                cancelButtonText: 'Cancelar',
            }).then((resultado) => {
                if (resultado.isConfirmed) {
                    document.getElementById('anioParaCargar').value = resultado.value;
                    document.getElementById('formularioCargarFeriados').submit();
                }
            });
        });
    </script>
@endpush
