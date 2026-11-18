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
                <div class="mb-3">
                    <label for="hor_vehiculo" class="form-label">Vehículo <span class="text-danger">*</span></label>
                    <select class="form-select" id="hor_vehiculo" name="vehiculo_id" required>
                        <option value="">Seleccione un vehículo</option>
                        @foreach ($vehiculos as $vehiculo)
                            <option value="{{ $vehiculo->id }}">{{ $vehiculo->placa }} — {{ $vehiculo->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="hor_tipo" class="form-label">Tipo de mantenimiento <span class="text-danger">*</span></label>
                    <select class="form-select" id="hor_tipo" name="tipo" required>
                        <option value="">Seleccione el tipo</option>
                        @foreach ($tipos as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="hor_dia" class="form-label">Día de la semana <span class="text-danger">*</span></label>
                    <select class="form-select" id="hor_dia" name="dia_semana" required>
                        <option value="">Seleccione el día</option>
                        @foreach ($dias as $dia)
                            <option value="{{ $dia }}">{{ $dia }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="hor_inicio" class="form-label">Hora de inicio <span class="text-danger">*</span></label>
                        <input type="time" class="form-control" id="hor_inicio" name="hora_inicio" required>
                    </div>
                    <div class="col-6">
                        <label for="hor_fin" class="form-label">Hora de fin <span class="text-danger">*</span></label>
                        <input type="time" class="form-control" id="hor_fin" name="hora_fin" required>
                    </div>
                </div>

                <div class="mb-0">
                    <label for="hor_responsable" class="form-label">Responsable <span class="text-danger">*</span></label>
                    <select class="form-select" id="hor_responsable" name="responsable_id" required>
                        <option value="">Seleccione al responsable</option>
                        @foreach ($responsables as $persona)
                            <option value="{{ $persona->id }}">{{ $persona->nombre_completo }} ({{ $persona->funcion->nombre }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar horario</button>
            </div>
        </form>
    </div>
</div>
