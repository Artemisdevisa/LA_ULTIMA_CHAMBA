{{--
    Modal reutilizable: sirve para registrar y para editar un grupo. Primero turno, vehículo y días; el personal se elige
    después, entre los disponibles. La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalGrupo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" id="formularioGrupo" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="registro_id" value="{{ old('registro_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nuevo Grupo de Personal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="nombre" class="form-label">Nombre del Grupo <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                           id="nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}"
                           placeholder="Ej. Grupo Norte - Mañana" required>
                    @error('nombre')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="turno_id" class="form-label">Turno <span class="text-danger">*</span></label>
                    <select name="turno_id" id="turno_id" class="form-select @error('turno_id') is-invalid @enderror" required>
                        <option value="">Seleccione un turno</option>
                        @foreach ($turnos as $turno)
                            <option value="{{ $turno->id }}" @selected(old('turno_id') == $turno->id)>
                                {{ $turno->nombre }} ({{ substr($turno->hora_inicio, 0, 5) }} - {{ substr($turno->hora_fin, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                    @error('turno_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="zona_id" class="form-label">Zona <span class="text-danger">*</span></label>
                    <select name="zona_id" id="zona_id" class="form-select @error('zona_id') is-invalid @enderror" required>
                        <option value="">Seleccione una zona</option>
                        @foreach ($zonas as $zona)
                            <option value="{{ $zona->id }}" @selected(old('zona_id') == $zona->id)>
                                {{ $zona->nombre }}@if ($zona->distrito) — {{ $zona->distrito->nombre }}@endif{{ $zona->estado ? '' : ' (inactiva)' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text text-danger" id="avisoZona"></div>
                    @error('zona_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="vehiculo_id" class="form-label">Vehículo <span class="text-danger">*</span></label>
                    <select name="vehiculo_id" id="vehiculo_id" class="form-select @error('vehiculo_id') is-invalid @enderror" required>
                        <option value="">Seleccione un vehículo</option>
                        @foreach ($vehiculos as $vehiculo)
                            <option value="{{ $vehiculo->id }}" data-capacidad="{{ $vehiculo->capacidad_ocupantes }}" data-inactivo="{{ $vehiculo->estado ? 0 : 1 }}"
                                    @selected(old('vehiculo_id') == $vehiculo->id)>
                                {{ $vehiculo->placa }}@if ($vehiculo->modelo) - {{ $vehiculo->modelo->nombre }}@endif
                                (Capacidad: {{ $vehiculo->capacidad_ocupantes }}){{ $vehiculo->estado ? '' : ' (inactivo)' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text fw-semibold text-primary" id="capacidadVehiculo"></div>
                    @error('vehiculo_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label d-block fw-semibold">Días de trabajo <span class="text-danger">*</span></label>
                    <div class="d-flex flex-wrap gap-3 p-2 bg-light rounded border">
                        @foreach ($dias as $dia)
                            <div class="form-check">
                                <input class="form-check-input check-dia" type="checkbox" name="dias_semana[]"
                                       value="{{ $dia }}" id="grupo_dia_{{ $dia }}"
                                       @checked(in_array($dia, (array) old('dias_semana', [])))>
                                <label class="form-check-label fw-semibold small" for="grupo_dia_{{ $dia }}">{{ $dia }}</label>
                            </div>
                        @endforeach
                    </div>
                    <div class="form-text">Selecciona los días de trabajo del grupo: con eso se muestra el personal disponible.</div>
                    @error('dias_semana')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    @error('dias_semana.*')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12"><hr class="my-1"></div>

                <div class="col-12">
                    <div class="small texto-suave" id="avisoPersonal">Elige el turno y al menos un día para ver el personal disponible.</div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Conductor <span class="text-danger">*</span></label>
                    <div id="zonaConductor"></div>
                    @error('conductor_id')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Ayudantes <span class="text-danger">*</span></label>
                    <div id="zonaAyudantes"></div>
                    <div class="form-text" id="resumenCapacidad">Selecciona al menos un ayudante.</div>
                    @error('ayudantes')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    @error('ayudantes.*')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Solo al editar: por qué se cambia el grupo (queda en su historial) --}}
                <div class="col-12 d-none" id="seccionMotivo">
                    <div class="p-3 rounded border bg-light">
                        <div class="fw-semibold mb-2"><i class="bi bi-chat-left-text me-1"></i>Motivo del cambio</div>
                        <div class="row g-2">
                            <div class="col-12 col-md-5">
                                <label for="motivo" class="form-label small mb-1">Motivo <span class="text-danger">*</span></label>
                                <select class="form-select @error('motivo') is-invalid @enderror" id="motivo" name="motivo">
                                    <option value="">-- Elige el motivo --</option>
                                    @foreach ($motivos as $motivoDeCambio)
                                        <option value="{{ $motivoDeCambio->nombre }}" @selected(old('motivo') === $motivoDeCambio->nombre)>{{ $motivoDeCambio->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-7">
                                <label for="motivo_detalle" class="form-label small mb-1">Detalle <span class="texto-suave">(opcional)</span></label>
                                <input type="text" class="form-control @error('motivo_detalle') is-invalid @enderror" id="motivo_detalle"
                                       name="motivo_detalle" maxlength="200" value="{{ old('motivo_detalle') }}"
                                       placeholder="Ej.: el vehículo entra a mantenimiento por dos semanas">
                            </div>
                        </div>
                        <div class="form-text">Obligatorio si cambias algo del grupo (turno, vehículo, zona, días o personal). Queda en el historial.</div>
                        @error('motivo')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @error('motivo_detalle')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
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
