{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalAsistencia" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioAsistencia" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="asistencia_id" id="asistencia_id" value="{{ old('asistencia_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nueva asistencia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        @php
                            $opcionesPersonal = $personal->map(fn ($persona) => ['id' => $persona->id, 'nombre' => $persona->nombre_completo, 'dni' => $persona->dni])->values()->all();
                        @endphp
                        <x-selector-personal prefijo="asistencia" :opciones="$opcionesPersonal" />
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="asistencia_fecha" class="form-label">Fecha <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('fecha') is-invalid @enderror"
                               id="asistencia_fecha" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" required>
                        @error('fecha')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="asistencia_hora_marcado" class="form-label">Hora <span class="text-danger">*</span></label>
                        <input type="time" class="form-control @error('hora_marcado') is-invalid @enderror"
                               id="asistencia_hora_marcado" name="hora_marcado" value="{{ old('hora_marcado', now()->format('H:i')) }}">
                        @error('hora_marcado')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="asistencia_turno_id" class="form-label">Turno</label>
                        <select class="form-select" id="asistencia_turno_id" name="turno_id">
                            <option value="">Automático</option>
                            @foreach ($turnos as $turno)
                                <option value="{{ $turno->id }}" @selected(old('turno_id') == $turno->id)>{{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} a {{ substr($turno->hora_fin, 0, 5) }})</option>
                            @endforeach
                        </select>
                        <div class="form-text" id="ayuda_turno">Automático: se toma de la hora o de la entrada abierta.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="asistencia_tipo" class="form-label">Tipo</label>
                        <select class="form-select" id="asistencia_tipo" name="tipo">
                            <option value="">Automático</option>
                            <option value="entrada" @selected(old('tipo') === 'entrada')>Entrada</option>
                            <option value="salida" @selected(old('tipo') === 'salida')>Salida</option>
                        </select>
                        <div class="form-text" id="ayuda_tipo">Automático: la primera marca del día es entrada y la siguiente salida.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="asistencia_estado_visible" class="form-label">Estado <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="asistencia_estado_visible" value="—" disabled>
                        <input type="hidden" name="estado" id="asistencia_estado" value="presente">
                        <div class="form-text" id="texto_estado_calculado">Escribe la hora para ver cómo se registrará.</div>
                        @error('estado')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="asistencia_notas" class="form-label">Notas <span class="texto-suave fw-normal">(opcional)</span></label>
                        <textarea class="form-control @error('notas') is-invalid @enderror" id="asistencia_notas" name="notas"
                                  rows="2" maxlength="500">{{ old('notas') }}</textarea>
                        @error('notas')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12" id="resumen_asistencia">
                        <div class="rounded-3 border p-3" style="background-color: #F0F9FF; border-color: #BAE6FD !important;">
                            <div class="row g-2 small mb-2">
                                <div class="col-md-6"><strong>Nombre completo:</strong> <span data-resumen="nombre"></span></div>
                                <div class="col-md-6"><strong>DNI:</strong> <span data-resumen="dni"></span></div>
                                <div class="col-md-6"><strong>Email:</strong> <span data-resumen="email"></span></div>
                                <div class="col-md-6"><strong>Teléfono:</strong> <span data-resumen="telefono"></span></div>
                            </div>
                            <div class="small fw-semibold mb-1">Registros del día:</div>
                            <ul class="small mb-2 ps-3" data-resumen="registros"></ul>
                            <div class="alert alert-warning py-1 px-2 small mb-0" data-resumen="aviso"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar</button>
            </div>
        </form>
    </div>
</div>
