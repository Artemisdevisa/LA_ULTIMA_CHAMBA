@extends('layouts.panel')

@section('title', 'Turnos - RECOLECTA')
@section('greeting', 'Turnos')
@section('role', 'Gestión de turnos de trabajo del personal')

@push('estilos')
    @include('panel.personal._estilos')
@endpush

@section('content')

    @include('panel.personal._alertas')

    {{-- ============ BARRA DE ACCIONES ============ --}}
    <div class="tarjeta shadow-sm p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-lg-5">
                <form method="GET" action="{{ route('panel.turnos.index') }}">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search texto-suave"></i></span>
                        <input type="text" name="q" value="{{ $busqueda }}" class="form-control border-start-0 ps-0"
                               placeholder="Buscar por nombre de turno">
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg d-flex gap-2 justify-content-lg-end">
                <button type="button" class="btn btn-verde" data-crear="modalTurno">
                    <i class="bi bi-plus-lg me-1"></i> Nuevo Turno
                </button>
            </div>
        </div>
    </div>

    {{-- ============ TABLA DE TURNOS ============ --}}
    <div class="tarjeta shadow-sm p-3 p-md-4">
        <div class="table-responsive">
            <table class="table table-hover tabla-panel align-middle">
                <thead>
                    <tr>
                        <th scope="col">Turno</th>
                        <th scope="col">Hora Inicio</th>
                        <th scope="col">Hora Fin</th>
                        <th scope="col">Horario</th>
                        <th scope="col">Descripción</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($turnos as $turno)
                        @php
                            $horaInicio = substr($turno->hora_inicio, 0, 5);
                            $horaFin = substr($turno->hora_fin, 0, 5);
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light text-primary" style="width: 32px; height: 32px;">
                                        <i class="bi bi-clock"></i>
                                    </span>
                                    <span class="fw-bold">{{ $turno->nombre }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $horaInicio }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $horaFin }}</span>
                            </td>
                            <td>
                                <span class="etiqueta etiqueta-azul">
                                    <i class="bi bi-clock-history me-1"></i>{{ $horaInicio }} - {{ $horaFin }}
                                </span>
                            </td>
                            <td>
                                <span class="text-truncate d-inline-block" style="max-width: 250px;">
                                    {{ $turno->descripcion ?? '—' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end">
                                    <x-boton-ver modal="modalTurnoVer" :registro="[
                                        'nombre' => $turno->nombre,
                                        'hora_inicio' => $horaInicio,
                                        'hora_fin' => $horaFin,
                                        'horario' => $horaInicio . ' - ' . $horaFin,
                                        'descripcion' => $turno->descripcion ?? 'Sin descripción',
                                        'creado_en' => optional($turno->creado_en)->format('d/m/Y H:i') ?? '—',
                                        'actualizado_en' => optional($turno->actualizado_en)->format('d/m/Y H:i') ?? '—',
                                    ]" />

                                    <x-boton-editar modal="modalTurno" :registro="[
                                        'id' => $turno->id,
                                        'nombre' => $turno->nombre,
                                        'hora_inicio' => $horaInicio,
                                        'hora_fin' => $horaFin,
                                        'descripcion' => $turno->descripcion ?? '',
                                    ]" />

                                    <x-boton-eliminar :ruta="route('panel.turnos.destroy', $turno)"
                                                      :nombre="$turno->nombre" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center texto-suave py-4">No hay turnos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($turnos->hasPages())
        <div class="mt-4">
            {{ $turnos->links() }}
        </div>
    @endif

    {{-- Modal para crear y editar turno --}}
    <x-modal-crear-editar id="modalTurno" titulo="Nuevo Turno" titulo-editar="Editar Turno"
                          :accion="route('panel.turnos.store')"
                          :base="route('panel.turnos.index')">

        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre del Turno <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                   id="nombre" name="nombre" maxlength="50" value="{{ old('nombre') }}"
                   placeholder="Ej. Mañana, Tarde, Noche" required>
            @error('nombre')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6">
                <label for="hora_inicio" class="form-label">Hora de Inicio <span class="text-danger">*</span></label>
                <input type="time" class="form-control @error('hora_inicio') is-invalid @enderror"
                       id="hora_inicio" name="hora_inicio" value="{{ old('hora_inicio') }}" required>
                @error('hora_inicio')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="hora_fin" class="form-label">Hora de Fin <span class="text-danger">*</span></label>
                <input type="time" class="form-control @error('hora_fin') is-invalid @enderror"
                       id="hora_fin" name="hora_fin" value="{{ old('hora_fin') }}" required>
                @error('hora_fin')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción <span class="texto-suave fw-normal">(opcional)</span></label>
            <textarea class="form-control @error('descripcion') is-invalid @enderror"
                      id="descripcion" name="descripcion" rows="3" maxlength="255"
                      placeholder="Ej. Turno de recolección matutina">{{ old('descripcion') }}</textarea>
            @error('descripcion')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

    </x-modal-crear-editar>

    {{-- Modal para ver detalle de turno --}}
    <x-modal-detalle id="modalTurnoVer" titulo="Detalle del Turno">
        <dl class="row mb-0">
            <dt class="col-sm-4 texto-suave">Nombre:</dt>
            <dd class="col-sm-8 fw-bold" data-campo="nombre"></dd>

            <dt class="col-sm-4 texto-suave">Hora de Inicio:</dt>
            <dd class="col-sm-8" data-campo="hora_inicio"></dd>

            <dt class="col-sm-4 texto-suave">Hora de Fin:</dt>
            <dd class="col-sm-8" data-campo="hora_fin"></dd>

            <dt class="col-sm-4 texto-suave">Horario:</dt>
            <dd class="col-sm-8" data-campo="horario"></dd>

            <dt class="col-sm-4 texto-suave">Descripción:</dt>
            <dd class="col-sm-8" data-campo="descripcion"></dd>

            <dt class="col-sm-4 texto-suave">Creado el:</dt>
            <dd class="col-sm-8" data-campo="creado_en"></dd>

            <dt class="col-sm-4 texto-suave">Actualizado el:</dt>
            <dd class="col-sm-8" data-campo="actualizado_en"></dd>
        </dl>
    </x-modal-detalle>

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalEl = document.getElementById('modalTurno');
            if (!modalEl) return;

            const formulario = modalEl.querySelector('form');
            if (!formulario) return;

            function limpiarErrores(form) {
                form.querySelectorAll('.is-invalid').forEach((campo) => campo.classList.remove('is-invalid'));
            }

            function mostrarErrores(form, errores) {
                limpiarErrores(form);
                Object.entries(errores).forEach(([campo, mensajes]) => {
                    const control = form.elements[campo];
                    if (!control) return;
                    control.classList.add('is-invalid');
                    let feedback = control.parentElement.querySelector('.invalid-feedback');
                    if (!feedback) {
                        feedback = document.createElement('div');
                        feedback.className = 'invalid-feedback';
                        control.parentElement.appendChild(feedback);
                    }
                    feedback.textContent = mensajes[0];
                });
            }

            formulario.addEventListener('submit', (evento) => {
                evento.preventDefault();
                const botonGuardar = formulario.querySelector('button[type="submit"]');
                botonGuardar.disabled = true;

                fetch(formulario.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(formulario)
                })
                .then(async (respuesta) => {
                    let cuerpo = null;
                    const texto = await respuesta.text();
                    try {
                        cuerpo = JSON.parse(texto);
                    } catch (e) {
                        throw new Error('El servidor respondió con un error no estructurado.');
                    }

                    if (respuesta.status === 422) {
                        mostrarErrores(formulario, cuerpo.errors ?? {});
                        return null;
                    }

                    if (!respuesta.ok) {
                        throw new Error(cuerpo.message || cuerpo.error || 'No se pudo guardar el turno.');
                    }

                    return cuerpo;
                })
                .then((cuerpo) => {
                    if (!cuerpo) return;

                    bootstrap.Modal.getInstance(modalEl)?.hide();
                    Swal.fire({
                        icon: 'success',
                        title: cuerpo.mensaje || 'Turno guardado con éxito',
                        timer: 1600,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.reload();
                    });
                })
                .catch((error) => {
                    Swal.fire({ icon: 'error', title: error.message });
                })
                .finally(() => {
                    botonGuardar.disabled = false;
                });
            });

            // Manejo AJAX al eliminar turno
            document.querySelectorAll('form[action*="/panel/turnos/"]').forEach((formEliminar) => {
                if (formEliminar.querySelector('input[name="_method"][value="DELETE"]')) {
                    formEliminar.addEventListener('submit', (evento) => {
                        evento.preventDefault();
                        fetch(formEliminar.action, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: new FormData(formEliminar)
                        })
                        .then(async (respuesta) => {
                            let cuerpo = null;
                            const texto = await respuesta.text();
                            try {
                                cuerpo = JSON.parse(texto);
                            } catch (e) {
                                throw new Error('Respuesta no válida del servidor.');
                            }

                            if (!respuesta.ok) {
                                throw new Error(cuerpo.error || cuerpo.message || 'No se pudo eliminar el turno.');
                            }

                            return cuerpo;
                        })
                        .then((cuerpo) => {
                            Swal.fire({
                                icon: 'success',
                                title: cuerpo.mensaje || 'Turno eliminado correctamente.',
                                timer: 1600,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        })
                        .catch((error) => {
                            Swal.fire({ icon: 'error', title: error.message });
                        });
                    });
                }
            });
        });
    </script>
@endpush
