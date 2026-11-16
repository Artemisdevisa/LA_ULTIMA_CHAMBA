{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalVacacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioVacacion" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="vacacion_id" id="vacacion_id" value="{{ old('vacacion_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nuevas vacaciones</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        @php
                            $opcionesPersonal = $personal->map(fn ($persona) => ['id' => $persona->id, 'nombre' => $persona->nombre_completo, 'dni' => $persona->dni])->values()->all();
                        @endphp
                        <x-selector-personal prefijo="vacacion" :opciones="$opcionesPersonal" />
                        <div class="form-text">Solo el personal nombrado o con contrato permanente.</div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="vacacion_anio" class="form-label">Año <span class="text-danger">*</span></label>
                        <input type="number" class="form-control @error('anio') is-invalid @enderror"
                               id="vacacion_anio" name="anio" value="{{ old('anio', now()->year) }}"
                               min="{{ now()->year }}" max="{{ now()->year + 1 }}" required>
                        @error('anio')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="vacacion_dias_solicitados" class="form-label">Días solicitados <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="{{ \App\Models\Vacacion::MAXIMO_DIAS_POR_ANIO }}"
                               class="form-control @error('dias_solicitados') is-invalid @enderror"
                               id="vacacion_dias_solicitados" name="dias_solicitados" value="{{ old('dias_solicitados') }}" required>
                        @error('dias_solicitados')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="vacacion_fecha_inicio" class="form-label">Fecha de inicio <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('fecha_inicio') is-invalid @enderror"
                               id="vacacion_fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio') }}"
                               min="{{ now()->toDateString() }}" required>
                        @error('fecha_inicio')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="vacacion_fecha_fin" class="form-label">Fecha de fin</label>
                        <input type="date" class="form-control" id="vacacion_fecha_fin" value="" disabled>
                        <div class="form-text">Se calcula sola: inicio + días solicitados.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="alert alert-light border mb-0 py-2 h-100 d-flex align-items-center" id="resumen_dias">
                            Elige los días y el inicio: el fin y el saldo se calculan solos (máximo 30 por año).
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="vacacion_notas" class="form-label">Notas <span class="texto-suave fw-normal">(opcional)</span></label>
                        <textarea class="form-control @error('notas') is-invalid @enderror"
                                  id="vacacion_notas" name="notas" rows="3" maxlength="500"
                                  placeholder="Observaciones o comentarios sobre la solicitud...">{{ old('notas') }}</textarea>
                        @error('notas')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <div class="alert alert-warning py-2 mb-0">
                            <strong>Importante:</strong>
                            <ul class="mb-0 ps-3">
                                <li>Solo personal <strong>activo</strong>, <strong>nombrado</strong> o con <strong>contrato permanente</strong> puede solicitar vacaciones.</li>
                                <li>Empiezan desde hoy y terminan dentro del mismo año (máximo {{ \App\Models\Vacacion::MAXIMO_DIAS_POR_ANIO }} días aprobados por año).</li>
                                <li>No se pueden solicitar vacaciones en fechas que coincidan con otras solicitudes aprobadas o pendientes.</li>
                                <li>No se aprueban si la persona ya está programada en recorridos de esas fechas: primero hay que reasignarla.</li>
                                <li>Las pendientes se pueden editar o eliminar. Si la persona vuelve antes de tiempo, a las aprobadas se les devuelven los días no tomados (desde hoy; lo ya disfrutado sigue contando).</li>
                            </ul>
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
