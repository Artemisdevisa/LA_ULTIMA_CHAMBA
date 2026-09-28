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
                        <td>
                            <div class="d-flex gap-2 justify-content-end">
                                <x-boton-ver modal="modalVacacionVer" :registro="[
                                    'personal' => $vacacion->personal->nombre_completo,
                                    'anio' => $vacacion->anio,
                                    'programados' => $vacacion->dias_programados,
                                    'pendientes' => $vacacion->dias_pendientes,
                                    'periodo' => $vacacion->fecha_inicio
                                        ? $vacacion->fecha_inicio->format('d/m/Y').' - '.$vacacion->fecha_fin->format('d/m/Y')
                                        : 'Sin fechas',
                                ]" />

                                <x-boton-editar modal="modalVacacion" :registro="$vacacion" />

                                <x-boton-eliminar :ruta="route('panel.personal.vacaciones.destroy', $vacacion)"
                                                  :nombre="'las vacaciones '.$vacacion->anio.' de '.$vacacion->personal->nombre_completo" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center texto-suave py-4">No hay vacaciones registradas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $vacaciones->links() }}
</div>
