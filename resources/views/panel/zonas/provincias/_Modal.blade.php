{{--
    Modal reutilizable: sirve para registrar y para editar.
    La acción, el método y los valores los define el JS del listado.
--}}
<div class="modal fade" id="modalProvincia" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formularioProvincia" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="provincia_id" value="{{ old('provincia_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nueva provincia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="provincia_departamento_id" class="form-label">Departamento</label>
                    <select class="form-select @error('departamento_id') is-invalid @enderror"
                            id="provincia_departamento_id" name="departamento_id" required>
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
                    <label for="provincia_nombre" class="form-label">Nombre</label>
                    <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                           id="provincia_nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}" required>
                    @error('nombre')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-0">
                    <label for="provincia_codigo" class="form-label">Código</label>
                    <input type="text" class="form-control text-uppercase @error('codigo') is-invalid @enderror"
                           id="provincia_codigo" name="codigo" maxlength="10" value="{{ old('codigo') }}" required>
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
