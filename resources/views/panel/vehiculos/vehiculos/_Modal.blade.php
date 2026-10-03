{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalVehiculo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioVehiculo" class="modal-content" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="metodoVehiculo" value="POST">
            <input type="hidden" name="vehiculo_id" id="vehiculoId" value="{{ old('vehiculo_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tituloModalVehiculo">Nuevo vehículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">

                    <div class="col-12 col-md-4">
                        <label for="placa" class="form-label">Placa</label>
                        <input type="text" class="form-control @error('placa') is-invalid @enderror"
                               id="placa" name="placa" maxlength="7" value="{{ old('placa') }}" required>
                        @error('placa')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6 col-md-4">
                        <label for="anio" class="form-label">Año</label>
                        <input type="number" class="form-control @error('anio') is-invalid @enderror"
                               id="anio" name="anio" min="1950" max="{{ date('Y') + 1 }}"
                               value="{{ old('anio', date('Y')) }}" required>
                        @error('anio')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6 col-md-4">
                        <label for="estado" class="form-label">Estado</label>
                        <select class="form-select @error('estado') is-invalid @enderror" id="estado" name="estado" required>
                            <option value="1" @selected(old('estado', '1') == '1')>Activo</option>
                            <option value="0" @selected(old('estado') === '0')>Inactivo</option>
                        </select>
                        @error('estado')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="modelo_id" class="form-label">Marca y modelo</label>
                        <select class="form-select @error('modelo_id') is-invalid @enderror" id="modelo_id" name="modelo_id" required>
                            <option value="">Seleccione...</option>
                            @foreach ($modelos as $modelo)
                                <option value="{{ $modelo->id }}" @selected(old('modelo_id') == $modelo->id)>
                                    {{ $modelo->marca->nombre }} {{ $modelo->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('modelo_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6 col-md-4">
                        <label for="tipo_vehiculo_id" class="form-label">Tipo</label>
                        <select class="form-select @error('tipo_vehiculo_id') is-invalid @enderror" id="tipo_vehiculo_id" name="tipo_vehiculo_id" required>
                            <option value="">Seleccione...</option>
                            @foreach ($tipos as $tipo)
                                <option value="{{ $tipo->id }}" @selected(old('tipo_vehiculo_id') == $tipo->id)>
                                    {{ $tipo->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('tipo_vehiculo_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6 col-md-4">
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

                    <div class="col-6 col-md-4">
                        <label for="capacidad_ocupantes" class="form-label">Ocupantes</label>
                        <input type="number" class="form-control @error('capacidad_ocupantes') is-invalid @enderror"
                               id="capacidad_ocupantes" name="capacidad_ocupantes" min="1"
                               value="{{ old('capacidad_ocupantes', 2) }}" required>
                        @error('capacidad_ocupantes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-6 col-md-4">
                        <label for="capacidad_carga" class="form-label">Carga (kg)</label>
                        <input type="number" class="form-control @error('capacidad_carga') is-invalid @enderror"
                               id="capacidad_carga" name="capacidad_carga" min="0"
                               value="{{ old('capacidad_carga', 0) }}" required>
                        @error('capacidad_carga')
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

                    <div class="col-12">
                        <label for="imagenes" class="form-label">Imágenes <span class="texto-suave fw-normal">(opcional, puedes elegir varias)</span></label>
                        <input type="file" multiple accept="image/png, image/jpeg, image/webp"
                               class="form-control @error('imagenes') is-invalid @enderror @error('imagenes.*') is-invalid @enderror"
                               id="imagenes" name="imagenes[]">
                        <div class="form-text">Si el vehículo no tiene imagen principal, la primera será la principal. Puedes cambiarla en "Imágenes".</div>
                        @error('imagenes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @error('imagenes.*')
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
