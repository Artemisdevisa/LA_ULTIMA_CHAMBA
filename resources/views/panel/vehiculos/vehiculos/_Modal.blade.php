{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalVehiculo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioVehiculo" class="modal-content">
            @csrf
            <input type="hidden" name="_method" id="metodoVehiculo" value="POST">
            <input type="hidden" name="vehiculo_id" id="vehiculoId" value="{{ old('vehiculo_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tituloModalVehiculo">Nuevo vehículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">

                    <div class="col-6">
                        <label for="codigo" class="form-label">Código</label>
                        <input type="text" class="form-control bg-light" id="codigo" name="codigo"
                               value="{{ old('codigo') }}" readonly>
                    </div>

                    <div class="col-6">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                               id="nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}"
                               placeholder="Nombre" style="text-transform: uppercase" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6">
                        <label for="placa" class="form-label">Placa</label>
                        <input type="text" class="form-control @error('placa') is-invalid @enderror"
                               id="placa" name="placa" maxlength="7" value="{{ old('placa') }}"
                               placeholder="ABC123, AB-1234 o ABC-123" style="text-transform: uppercase" required>
                        @error('placa')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6">
                        <label for="anio" class="form-label">Año</label>
                        <input type="number" class="form-control @error('anio') is-invalid @enderror"
                               id="anio" name="anio" min="1950" max="{{ date('Y') + 1 }}"
                               value="{{ old('anio', date('Y')) }}" required>
                        @error('anio')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6">
                        <label for="marca_id" class="form-label">Marca</label>
                        <select class="form-select" id="marca_id" required>
                            <option value="">Seleccione...</option>
                            @foreach ($marcas as $marca)
                                <option value="{{ $marca->id }}" data-activa="{{ $marca->estado ? 1 : 0 }}">
                                    {{ $marca->nombre }}{{ $marca->estado ? '' : ' (inactiva)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6">
                        <label for="modelo_id" class="form-label">Modelo</label>
                        <select class="form-select @error('modelo_id') is-invalid @enderror" id="modelo_id" name="modelo_id" required>
                            <option value="">Seleccione...</option>
                            @foreach ($modelos as $modelo)
                                <option value="{{ $modelo->id }}" data-marca="{{ $modelo->marca_id }}" data-activo="{{ $modelo->estado ? 1 : 0 }}" @selected(old('modelo_id') == $modelo->id)>
                                    {{ $modelo->nombre }}{{ $modelo->estado ? '' : ' (inactivo)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('modelo_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6">
                        <label for="tipo_vehiculo_id" class="form-label">Tipo</label>
                        <select class="form-select @error('tipo_vehiculo_id') is-invalid @enderror" id="tipo_vehiculo_id" name="tipo_vehiculo_id" required>
                            <option value="">Seleccione...</option>
                            @foreach ($tipos as $tipo)
                                <option value="{{ $tipo->id }}" data-activo="{{ $tipo->estado ? 1 : 0 }}" @selected(old('tipo_vehiculo_id') == $tipo->id)>
                                    {{ $tipo->nombre }}{{ $tipo->estado ? '' : ' (inactivo)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('tipo_vehiculo_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6">
                        <label for="color_id" class="form-label">Color</label>
                        <select class="form-select @error('color_id') is-invalid @enderror" id="color_id" name="color_id" required>
                            <option value="">Seleccione...</option>
                            @foreach ($colores as $color)
                                <option value="{{ $color->id }}" @selected(old('color_id') == $color->id)>
                                    {{ $color->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('color_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6">
                        <label for="capacidad_ocupantes" class="form-label">Capacidad de Personas</label>
                        <input type="number" class="form-control @error('capacidad_ocupantes') is-invalid @enderror"
                               id="capacidad_ocupantes" name="capacidad_ocupantes" min="1" max="10"
                               value="{{ old('capacidad_ocupantes', 2) }}" required>
                        @error('capacidad_ocupantes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6">
                        <label for="capacidad_carga" class="form-label">Capacidad de Carga (Tn)</label>
                        <input type="number" class="form-control @error('capacidad_carga') is-invalid @enderror"
                               id="capacidad_carga" name="capacidad_carga" min="0" max="9999.99" step="0.01"
                               value="{{ old('capacidad_carga', 0) }}" required>
                        @error('capacidad_carga')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6">
                        <label for="capacidad_combustible" class="form-label">Capacidad de Combustible (L)</label>
                        <input type="number" class="form-control @error('capacidad_combustible') is-invalid @enderror"
                               id="capacidad_combustible" name="capacidad_combustible" min="0" max="9999"
                               value="{{ old('capacidad_combustible', 0) }}" required>
                        @error('capacidad_combustible')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6">
                        <label for="capacidad_compactacion" class="form-label">Capacidad de Compactación (Tn)</label>
                        <input type="number" class="form-control @error('capacidad_compactacion') is-invalid @enderror"
                               id="capacidad_compactacion" name="capacidad_compactacion" min="0" max="9999.99" step="0.01"
                               value="{{ old('capacidad_compactacion', 0) }}" required>
                        @error('capacidad_compactacion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control @error('descripcion') is-invalid @enderror"
                                  id="descripcion" name="descripcion" rows="2" maxlength="255" required>{{ old('descripcion') }}</textarea>
                        @error('descripcion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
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
