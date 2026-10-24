@extends('layouts.panel')

@section('title', 'Feriados - RECOLECTA')
@section('greeting', 'Feriados')
@section('role', 'Días feriados que afectan la programación de rutas')

@push('estilos')
    @include('panel.personal._estilos')
    <style>
        /* Tarjetas de resumen: fondo blanco como el resto del panel, con un acento de la paleta (verde, azul marino, ámbar, gris) */
        .tarjeta-resumen {
            border-left: 4px solid var(--acento);
            height: 100%;
        }
        .tarjeta-resumen .icono {
            width: 3rem;
            height: 3rem;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            background-color: var(--acento-suave);
            color: var(--acento);
            flex-shrink: 0;
        }
        .tarjeta-resumen .cifra {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1.1;
            color: var(--color-dark);
        }
        .acento-marino { --acento: var(--color-dark); --acento-suave: #E2E8F0; }
        .acento-verde { --acento: var(--color-primary); --acento-suave: var(--color-primary-soft); }
        .acento-ambar { --acento: #B45309; --acento-suave: #FEF3C7; }
        .acento-gris { --acento: var(--color-muted); --acento-suave: #F1F5F9; }
    </style>
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ TARJETAS DE RESUMEN ============ --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="tarjeta tarjeta-resumen acento-marino shadow-sm p-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="cifra" data-tarjeta="total">{{ $resumen['total'] }}</div>
                    <div class="fw-semibold">Total Feriados</div>
                    <div class="small texto-suave">de todos los años</div>
                </div>
                <span class="icono"><i class="bi bi-flag"></i></span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="tarjeta tarjeta-resumen acento-verde shadow-sm p-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="cifra" data-tarjeta="activos">{{ $resumen['activos'] }}</div>
                    <div class="fw-semibold">Feriados Activos</div>
                    <div class="small texto-suave">los que cuentan al programar</div>
                </div>
                <span class="icono"><i class="bi bi-check-circle"></i></span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="tarjeta tarjeta-resumen acento-ambar shadow-sm p-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="cifra" data-tarjeta="proximos">{{ $resumen['proximos'] }}</div>
                    <div class="fw-semibold">Próximos Feriados</div>
                    <div class="small texto-suave">en los próximos 90 días</div>
                    <div class="small" data-tarjeta="siguiente">
                        @if ($resumen['siguiente'])
                            Siguiente: {{ $resumen['siguiente']->fecha->format('d/m/Y') }} · {{ $resumen['siguiente']->descripcion }}
                        @else
                            No hay feriados activos por venir
                        @endif
                    </div>
                </div>
                <span class="icono"><i class="bi bi-hourglass-split"></i></span>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="tarjeta tarjeta-resumen acento-gris shadow-sm p-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="cifra" data-tarjeta="anio">{{ $resumen['anio_actual'] }}</div>
                    <div class="fw-semibold">Año Actual</div>
                    <div class="small texto-suave">{{ $resumen['del_anio'] }} {{ $resumen['del_anio'] === 1 ? 'feriado cargado' : 'feriados cargados' }}</div>
                </div>
                <span class="icono"><i class="bi bi-calendar3"></i></span>
            </div>
        </div>
    </div>

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        @if ($erroresDeFiltro->any())
            <div class="alert alert-warning py-2" role="alert">
                <div class="fw-semibold">Se ignoró un filtro:</div>
                <ul class="mb-0 small">
                    @foreach ($erroresDeFiltro->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="GET" action="{{ route('panel.feriados.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
                <label for="filtro_q" class="form-label small mb-1">Descripción</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                    <input type="text" id="filtro_q" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                           placeholder="Buscar por descripción">
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <label for="filtro_anio" class="form-label small mb-1">Año</label>
                <select class="form-select" id="filtro_anio" name="anio" onchange="this.form.submit()">
                    <option value="0" @selected($anio === 0)>Todos los años</option>
                    @foreach ($anios as $opcion)
                        <option value="{{ $opcion }}" @selected($anio === $opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-lg-2">
                <label for="filtro_desde" class="form-label small mb-1">Fecha inicio</label>
                <input type="date" class="form-control" id="filtro_desde" name="desde" value="{{ $desde }}">
            </div>

            <div class="col-6 col-lg-2">
                <label for="filtro_hasta" class="form-label small mb-1">Fecha fin</label>
                <input type="date" class="form-control" id="filtro_hasta" name="hasta" value="{{ $hasta }}">
            </div>

            <div class="col-6 col-lg-1">
                <label for="filtro_estado" class="form-label small mb-1">Estado</label>
                <select class="form-select" id="filtro_estado" name="estado">
                    <option value="">Todos</option>
                    <option value="activo" @selected($estado === 'activo')>Activo</option>
                    <option value="inactivo" @selected($estado === 'inactivo')>Inactivo</option>
                </select>
            </div>

            <div class="col-12 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-oscuro flex-grow-1"><i class="bi bi-funnel me-1"></i> Filtrar</button>
                @if ($busqueda !== '' || $desde || $hasta || $estado)
                    <a href="{{ route('panel.feriados.index') }}" class="btn btn-outline-neutro" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>

            <div class="col-12 d-flex gap-2 justify-content-lg-end">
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
                        <th scope="col">Creación</th>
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
                            <td class="small">
                                {{ $feriado->created_at?->format('d/m/Y') ?? '—' }}
                                <div class="texto-suave">{{ $feriado->created_at?->format('H:i') }}</div>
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
                            <td colspan="6" class="text-center texto-suave py-4">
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
