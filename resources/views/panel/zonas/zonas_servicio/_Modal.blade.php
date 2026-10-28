{{--
    Modal reutilizable: sirve para registrar y para editar (con dibujo de perímetro).
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalZona" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-zona modal-dialog-scrollable modal-dialog-centered">
        <form method="POST" id="formularioZona" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="zona_id" value="{{ old('zona_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nueva Zona</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
            <div class="row g-4">

                {{-- Columna del formulario --}}
                <div class="col-12 col-lg-4">
                    <div class="mb-3">
                        <label for="zona_nombre" class="form-label">Nombre de la zona <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                               id="zona_nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Ubicación en cascada: Departamento → Provincia → Distrito (cada uno se habilita al elegir el anterior). --}}
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="zona_departamento_id" class="form-label">Departamento <span class="text-danger">*</span></label>
                            <select class="form-select" id="zona_departamento_id" name="departamento_id" required>
                                <option value="">Seleccione...</option>
                                @foreach ($departamentos as $departamento)
                                    <option value="{{ $departamento->id }}">{{ $departamento->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="zona_provincia_id" class="form-label">Provincia <span class="text-danger">*</span></label>
                            <select class="form-select" id="zona_provincia_id" name="provincia_id" required disabled>
                                <option value="">Seleccione...</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="zona_distrito_id" class="form-label">Distrito <span class="text-danger">*</span></label>
                            <select class="form-select @error('distrito_id') is-invalid @enderror"
                                    id="zona_distrito_id" name="distrito_id" required disabled>
                                <option value="">Seleccione...</option>
                            </select>
                            @error('distrito_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="zona_descripcion" class="form-label">
                            Descripción <span class="texto-suave fw-normal">(opcional)</span>
                        </label>
                        <textarea class="form-control @error('descripcion') is-invalid @enderror"
                                  id="zona_descripcion" name="descripcion" rows="4" maxlength="255">{{ old('descripcion') }}</textarea>
                        @error('descripcion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="zona_residuos_promedio_kg" class="form-label">
                                Residuos prom. (kg) <span class="texto-suave fw-normal">(opcional)</span>
                            </label>
                            <input type="number" class="form-control @error('residuos_promedio_kg') is-invalid @enderror"
                                   id="zona_residuos_promedio_kg" name="residuos_promedio_kg"
                                   min="0" max="999999.99" step="0.01" value="{{ old('residuos_promedio_kg') }}">
                            @error('residuos_promedio_kg')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="zona_area" class="form-label">Área calculada</label>
                            <input type="text" class="form-control" id="zona_area" value="—" readonly tabindex="-1">
                            <div class="form-text">Se calcula al guardar el perímetro.</div>
                        </div>
                    </div>
                </div>

                {{-- Columna del mapa --}}
                <div class="col-12 col-lg-8">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <button type="button" class="btn btn-sm btn-verde" id="zonaBtnEditar">
                            <i class="bi bi-pencil me-1"></i> <span>Editar perímetro</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-neutro" id="zonaBtnAgregar" disabled>
                            <i class="bi bi-geo-alt me-1"></i> Agregar punto
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-neutro" id="zonaBtnDeshacer" disabled>
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Deshacer último punto
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-neutro" id="zonaBtnLimpiar" disabled>
                            <i class="bi bi-eraser me-1"></i> Limpiar perímetro
                        </button>
                    </div>

                    <div id="mapaZona" class="mapa-zona rounded border"></div>

                    <p class="small texto-suave mt-2 mb-0">
                        Pulsa «Editar perímetro» y haz clic en el mapa para marcar cada punto (mínimo 3);
                        arrastra un punto numerado para ajustarlo. Al terminar, pulsa «Guardar perímetro» para calcular el área.
                    </p>
                    <p class="small text-danger mb-0 @if (! $errors->has('coordenadas') && ! $errors->has('coordenadas.*')) d-none @endif" id="zonaAviso">
                        @if ($errors->has('coordenadas') || $errors->has('coordenadas.*'))
                            {{ $errors->first('coordenadas') ?: ($errors->first('coordenadas.*') ?: 'Dibuja y guarda un perímetro de al menos 3 puntos.') }}
                        @endif
                    </p>

                    {{-- Tabla temporal editable de coordenadas sincronizada con el mapa --}}
                    <div class="mt-3">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="small fw-bold text-dark">
                                <i class="bi bi-geo-alt-fill text-success me-1"></i> Coordenadas del perímetro
                            </span>
                            <span class="badge bg-light text-dark border small" id="zonaContadorPuntos">0 puntos</span>
                        </div>
                        <div class="table-responsive border rounded" style="max-height: 200px; overflow-y: auto;">
                            <table class="table table-sm table-hover align-middle mb-0 text-center" style="font-size: .8rem;">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width: 45px;">#</th>
                                        <th>Latitud</th>
                                        <th>Longitud</th>
                                        <th style="width: 55px;">Quitar</th>
                                    </tr>
                                </thead>
                                <tbody id="zonaTablaPuntos">
                                    <tr>
                                        <td colspan="4" class="text-muted py-2 small">Aún no hay puntos trazados.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="form-text small">Puedes quitar puntos específicos de la lista antes de guardar la zona.</div>
                    </div>

                    {{-- Puntos del perímetro ya guardados: son los que se envían al servidor. --}}
                    <div id="zonaCoordenadas"></div>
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
