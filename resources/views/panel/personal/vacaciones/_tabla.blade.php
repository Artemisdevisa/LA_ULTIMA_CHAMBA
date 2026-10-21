{{-- ============ TABLA DE VACACIONES ============ --}}
@php($etiquetasEstado = ['pendiente' => 'estado-ambar', 'aprobado' => 'estado-activo', 'rechazado' => 'estado-rojo'])
<div class="tarjeta shadow-sm p-3 p-md-4">
    <div class="table-responsive">
        <table class="table table-hover tabla-panel align-middle">
            <thead>
                <tr>
                    <th scope="col">Personal</th>
                    <th scope="col">Año</th>
                    <th scope="col">Fecha solicitud</th>
                    <th scope="col">Periodo</th>
                    <th scope="col">Días solicitados</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Notas</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vacaciones as $vacacion)
                    <tr>
                        <td class="fw-bold">{{ $vacacion->personal->nombre_completo }}</td>
                        <td>{{ $vacacion->anio }}</td>
                        <td>{{ $vacacion->fecha_solicitud->format('d/m/Y') }}</td>
                        <td>
                            @if ($vacacion->fecha_inicio)
                                {{ $vacacion->fecha_inicio->format('d/m/Y') }} - {{ $vacacion->fecha_fin->format('d/m/Y') }}
                            @else
                                <span class="texto-suave">Sin fechas</span>
                            @endif
                        </td>
                        <td>{{ $vacacion->dias_programados }}</td>
                        <td><span class="estado {{ $etiquetasEstado[$vacacion->estado] ?? 'estado-gris' }}">{{ ucfirst($vacacion->estado) }}</span></td>
                        <td>{{ $vacacion->notas ?? '—' }}</td>
                        <td>
                            <div class="d-flex gap-2 justify-content-end align-items-center">
                                <x-boton-ver modal="modalVacacionVer" :registro="[
                                    'personal' => $vacacion->personal->nombre_completo,
                                    'anio' => $vacacion->anio,
                                    'estado' => ucfirst($vacacion->estado),
                                    'solicitud' => $vacacion->fecha_solicitud->format('d/m/Y'),
                                    'programados' => $vacacion->dias_programados,
                                    'pendientes' => $vacacion->dias_pendientes,
                                    'notas' => $vacacion->notas ?? '—',
                                    'periodo' => $vacacion->fecha_inicio
                                        ? $vacacion->fecha_inicio->format('d/m/Y').' - '.$vacacion->fecha_fin->format('d/m/Y')
                                        : 'Sin fechas',
                                ]" />

                                @if ($vacacion->estado === 'pendiente')
                                    <form method="POST" action="{{ route('panel.personal.vacaciones.aprobar', $vacacion) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-verde" title="Aprobar">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('panel.personal.vacaciones.rechazar', $vacacion) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-rojo" title="Rechazar">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </form>

                                    <x-boton-editar modal="modalVacacion" :registro="[
                                        'id' => $vacacion->id,
                                        'personal_id' => $vacacion->personal_id,
                                        'anio' => $vacacion->anio,
                                        'fecha_inicio' => $vacacion->fecha_inicio->toDateString(),
                                        'dias_solicitados' => $vacacion->dias_programados,
                                        'notas' => $vacacion->notas,
                                    ]" />

                                    <x-boton-eliminar :ruta="route('panel.personal.vacaciones.destroy', $vacacion)"
                                                      :nombre="'las vacaciones '.$vacacion->anio.' de '.$vacacion->personal->nombre_completo" />
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center texto-suave py-4">No hay vacaciones registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $vacaciones->links() }}
</div>
