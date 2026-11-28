{{--
    Modal reutilizable: sirve para registrar y para editar un horario del mantenimiento.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalHorario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formularioHorario" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="horario_id" value="">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Registrar horario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="alert alert-warning d-none" id="avisoHorarioBloqueado">
                    Este horario ya tiene días con imagen o realizados: no se puede editar.
                </div>
                <fieldset id="camposHorario" class="row g-3">
                    <div class="col-12">
                        <label for="vehiculo_id" class="form-label">Vehículo</label>
                        <select class="form-select" id="vehiculo_id" name="vehiculo_id" required>
                            <option value="">Seleccione un vehículo</option>
                            @foreach ($vehiculos as $vehiculo)
                                <option value="{{ $vehiculo->id }}">{{ $vehiculo->nombre }} ({{ $vehiculo->placa }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="tipo" class="form-label">Tipo de mantenimiento</label>
                        <select class="form-select" id="tipo" name="tipo" required>
                            <option value="">Seleccione</option>
                            @foreach (\App\Models\HorarioMantenimiento::TIPOS as $valor => $texto)
                                <option value="{{ $valor }}">{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="dia_semana" class="form-label">Día de la semana</label>
                        <select class="form-select" id="dia_semana" name="dia_semana" required>
                            <option value="">Seleccione</option>
                            @foreach (\App\Models\HorarioMantenimiento::DIAS as $valor => $texto)
                                <option value="{{ $valor }}">{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="hora_inicio" class="form-label">Hora de inicio</label>
                        <input type="time" class="form-control" id="hora_inicio" name="hora_inicio" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="hora_fin" class="form-label">Hora de fin</label>
                        <input type="time" class="form-control" id="hora_fin" name="hora_fin" required>
                    </div>

                    <div class="col-12">
                        <label for="responsable_id" class="form-label">Responsable</label>
                        <select class="form-select" id="responsable_id" name="responsable_id" required>
                            <option value="">Seleccione un conductor o ayudante</option>
                            @foreach ($responsables as $responsable)
                                <option value="{{ $responsable->id }}">{{ $responsable->nombre_legible }} ({{ $responsable->funcion->nombre }})</option>
                            @endforeach
                        </select>
                    </div>
                </fieldset>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde" id="btnGuardarHorario"><i class="bi bi-save me-1"></i> Guardar horario</button>
            </div>
        </form>
    </div>
</div>
