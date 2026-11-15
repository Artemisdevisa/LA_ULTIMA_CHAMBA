{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalDistrito" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formularioDistrito" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="distrito_id" value="{{ old('distrito_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nuevo distrito</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="distrito_departamento_id" class="form-label">Departamento</label>
                    <select class="form-select @error('departamento_id') is-invalid @enderror"
                            id="distrito_departamento_id" name="departamento_id" required
                            onchange="filtrarProvincias(document.getElementById('distrito_provincia_id'), this.value)">
                        <option value="">Seleccione...</option>
                        @foreach ($departamentos as $departamento)
                            <option value="{{ $departamento->id }}" @selected((string) old('departamento_id') === (string) $departamento->id)>
                                {{ $departamento->nombre }}
                            </option>
                        @endforeach
                    </select>
                    @error('departamento_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="distrito_provincia_id" class="form-label">Provincia</label>
                    <select class="form-select @error('provincia_id') is-invalid @enderror"
                            id="distrito_provincia_id" name="provincia_id" required>
                        <option value="">Seleccione un departamento primero...</option>
                        @foreach ($provincias as $provincia)
                            <option value="{{ $provincia->id }}" data-departamento="{{ $provincia->departamento_id }}"
                                    @selected((string) old('provincia_id') === (string) $provincia->id)>
                                {{ $provincia->nombre }}
                            </option>
                        @endforeach
                    </select>
                    @error('provincia_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="distrito_nombre" class="form-label">Nombre</label>
                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                           id="distrito_nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}" required>
                    @error('nombre')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-0">
                    <label for="distrito_codigo" class="form-label">Código</label>
                    <input type="text" class="form-control text-uppercase @error('codigo') is-invalid @enderror"
                           id="distrito_codigo" name="codigo" maxlength="10" value="{{ old('codigo') }}" required>
                    @error('codigo')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar</button>
            </div>
        </form>
    </div>
</div>
