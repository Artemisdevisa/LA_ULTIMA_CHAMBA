@php
    $etiquetasEstado = [
        'presente' => 'etiqueta-verde',
        'tardanza' => 'etiqueta-ambar',
        'ausente' => 'etiqueta-roja',
    ];
@endphp

{{-- ============ TABLA DE ASISTENCIAS ============ --}}
<div class="tarjeta shadow-sm p-3 p-md-4">
    <div class="table-responsive">
        <table class="table table-hover tabla-panel align-middle">
            <thead>
                <tr>
                    <th scope="col">Personal</th>
                    <th scope="col">DNI</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Hora</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Turno</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($asistencias as $asistencia)
                    @php
                        $hora = $asistencia->hora_marcado ? substr($asistencia->hora_marcado, 0, 5) : null;
                    @endphp
                    <tr>
                        <td class="fw-bold">{{ $asistencia->personal->nombre_completo }}</td>
                        <td class="texto-suave">{{ $asistencia->personal->dni }}</td>
                        <td>{{ $asistencia->fecha->format('d/m/Y') }}</td>
                        <td>{{ $hora ?? '—' }}</td>
                        <td>{{ $asistencia->tipo ? ucfirst($asistencia->tipo) : '—' }}</td>
                        <td>{{ $asistencia->turno?->nombre ?? '—' }}</td>
                        <td><span class="etiqueta {{ $etiquetasEstado[$asistencia->estado] ?? 'etiqueta-gris' }}">{{ ucfirst($asistencia->estado) }}</span></td>
                        <td>
                            <div class="d-flex gap-2 justify-content-end">
                                <x-boton-ver modal="modalAsistenciaVer" :registro="[
                                    'personal' => $asistencia->personal->nombre_completo,
                                    'dni' => $asistencia->personal->dni,
                                    'fecha' => $asistencia->fecha->format('d/m/Y'),
                                    'hora' => $hora ?? '—',
                                    'tipo' => $asistencia->tipo ? ucfirst($asistencia->tipo) : '—',
                                    'turno' => $asistencia->turno?->nombre ?? '—',
                                    'estado' => ucfirst($asistencia->estado),
                                    'notas' => $asistencia->notas ?? '—',
                                ]" />

                                <x-boton-editar modal="modalAsistencia" :registro="[
                                    'id' => $asistencia->id,
                                    'personal_id' => $asistencia->personal_id,
                                    'fecha' => $asistencia->fecha->format('Y-m-d'),
                                    'hora_marcado' => $hora ?? '',
                                    'estado' => $asistencia->estado,
                                    'notas' => $asistencia->notas ?? '',
                                ]" />

                                <x-boton-eliminar :ruta="route('panel.personal.asistencias.destroy', $asistencia)"
                                                  :nombre="'la asistencia del '.$asistencia->fecha->format('d/m/Y').' de '.$asistencia->personal->nombre_completo" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center texto-suave py-4">No hay asistencias para mostrar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $asistencias->links() }}
</div>
