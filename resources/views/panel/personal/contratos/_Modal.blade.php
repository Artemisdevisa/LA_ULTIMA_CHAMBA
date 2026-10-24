{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalContrato" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioContrato" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="contrato_id" id="contrato_id" value="{{ old('contrato_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nuevo contrato</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        @php
                            $opcionesPersonal = $personal->map(fn ($persona) => ['id' => $persona->id, 'nombre' => $persona->nombre_completo, 'dni' => $persona->dni])->values()->all();
                        @endphp
                        <x-selector-personal prefijo="contrato" :opciones="$opcionesPersonal" />
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="contrato_tipo" class="form-label">Tipo de contrato <span class="text-danger">*</span></label>
                        <select class="form-select @error('tipo') is-invalid @enderror" id="contrato_tipo" name="tipo" required>
                            <option value="">Seleccione...</option>
                            @foreach (\App\Models\Contrato::TIPOS as $tipo)
                                <option value="{{ $tipo }}" @selected(old('tipo') === $tipo)>{{ \App\Models\Contrato::etiquetaTipo($tipo) }}</option>
                            @endforeach
                        </select>
                        @error('tipo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="contrato_fecha_inicio" class="form-label">Fecha de inicio <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('fecha_inicio') is-invalid @enderror"
                               id="contrato_fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio') }}" required>
                        @error('fecha_inicio')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6" id="grupo_fecha_termino">
                        <label for="contrato_fecha_termino" class="form-label">Fecha de término <span class="text-danger" id="asterisco_fecha_termino">*</span></label>
                        <input type="date" class="form-control @error('fecha_termino') is-invalid @enderror"
                               id="contrato_fecha_termino" name="fecha_termino" value="{{ old('fecha_termino') }}">
                        <div class="form-text">Temporal: obligatoria, máximo 3 meses. Nombrado o permanente: se pone al editar, cuando la persona deja de trabajar.</div>
                        <div class="form-text text-warning-emphasis d-none" id="aviso_fecha_termino">
                            <i class="bi bi-info-circle me-1"></i>Se quitó la fecha de término: un contrato nombrado o permanente es indefinido.
                        </div>
                        @error('fecha_termino')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="contrato_salario" class="form-label">Salario (S/) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" class="form-control @error('salario') is-invalid @enderror"
                               id="contrato_salario" name="salario" value="{{ old('salario') }}" required>
                        @error('salario')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="contrato_periodo_prueba_meses" class="form-label">Período de prueba <span class="texto-suave fw-normal">(opcional, en meses)</span></label>
                        <input type="number" min="1" max="6" class="form-control @error('periodo_prueba_meses') is-invalid @enderror"
                               id="contrato_periodo_prueba_meses" name="periodo_prueba_meses" value="{{ old('periodo_prueba_meses') }}">
                        @error('periodo_prueba_meses')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="contrato_activo"
                                   name="activo" value="1" @checked(old('activo', ! old('contrato_id')))>
                            <label class="form-check-label" for="contrato_activo">¿Contrato activo?</label>
                        </div>
                        <div class="form-text">Solo los contratos activos se revisan contra los demás (espera, duración y cruce de fechas). Un contrato inactivo se guarda sin esa revisión.</div>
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
