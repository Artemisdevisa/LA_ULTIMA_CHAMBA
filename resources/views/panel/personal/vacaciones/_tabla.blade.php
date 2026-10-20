{{-- ============ TABLA DE VACACIONES ============ --}}
<div class="tarjeta shadow-sm p-3 p-md-4">
    <div class="table-responsive">
        <table class="table table-hover tabla-panel align-middle">
            <thead>
                <tr>
                    <th scope="col">Personal</th>
                    <th scope="col">Año</th>
                    <th scope="col">Días programados</th>
                    <th scope="col">Días pendientes</th>
                    <th scope="col">Periodo</th>
                    <th scope="col" class="text-center">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vacaciones as $vacacion)
                    <tr>
                        <td class="fw-bold">{{ $vacacion->personal->nombre_completo }}</td>
                        <td>{{ $vacacion->anio }}</td>
                        <td>{{ $vacacion->dias_programados }}</td>
                        <td>{{ $vacacion->dias_pendientes }}</td>
                        <td>
                            @if ($vacacion->fecha_inicio)
                                {{ $vacacion->fecha_inicio->format('d/m/Y') }} - {{ $vacacion->fecha_fin->format('d/m/Y') }}
                            @else
                                <span class="texto-suave">Sin fechas</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($vacacion->estado === 'Aprobada')
                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Aprobada</span>
                            @elseif ($vacacion->estado === 'Rechazada')
                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Rechazada</span>
                            @else
                                <span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i>Pendiente</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-2 justify-content-end align-items-center">
                                <x-boton-ver modal="modalVacacionVer" :registro="[
                                    'personal' => $vacacion->personal->nombre_completo,
                                    'anio' => $vacacion->anio,
                                    'programados' => $vacacion->dias_programados,
                                    'pendientes' => $vacacion->dias_pendientes,
                                    'estado' => $vacacion->estado ?? 'Pendiente',
                                    'periodo' => $vacacion->fecha_inicio
                                        ? $vacacion->fecha_inicio->format('d/m/Y').' - '.$vacacion->fecha_fin->format('d/m/Y')
                                        : 'Sin fechas',
                                ]" />

                                @if ($vacacion->estado === 'Pendiente')
                                    <form method="POST" action="{{ route('panel.personal.vacaciones.aprobar', $vacacion) }}" class="d-inline form-aprobar-vacacion">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Aprobar solicitud"
                                                data-aprobar-vacacion data-persona="{{ $vacacion->personal->nombre_completo }}"
                                                data-dias="{{ $vacacion->dias_programados }}">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('panel.personal.vacaciones.rechazar', $vacacion) }}" class="d-inline form-rechazar-vacacion">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Rechazar solicitud"
                                                data-rechazar-vacacion data-persona="{{ $vacacion->personal->nombre_completo }}">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </form>

                                    <x-boton-editar modal="modalVacacion" :registro="$vacacion" />

                                    <x-boton-eliminar :ruta="route('panel.personal.vacaciones.destroy', $vacacion)"
                                                      :nombre="'las vacaciones '.$vacacion->anio.' de '.$vacacion->personal->nombre_completo" />
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center texto-suave py-4">No hay vacaciones registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $vacaciones->links() }}
</div>
