<div class="modal fade" id="modalCategoria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioCategoria" class="modal-content" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="metodoCategoria" value="POST">
            <input type="hidden" name="categoria_id" id="categoriaId" value="{{ old('categoria_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tituloModal">Nueva Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control @error('nombre') is-invalid @enderror"
                               name="nombre" maxlength="100" value="{{ old('nombre') }}" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Familia</label>
                        <select class="form-select @error('familia_id') is-invalid @enderror"
                                name="familia_id" required>
                            <option value="">Seleccionar familia...</option>
                            @foreach($familias as $familia)
                                <option value="{{ $familia->id }}"
                                    {{ old('familia_id') == $familia->id ? 'selected' : '' }}>
                                    {{ $familia->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('familia_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label">Logo</label>
                        <input type="file" class="form-control @error('logo') is-invalid @enderror"
                               name="logo" accept="image/*">
                        @error('logo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control @error('descripcion') is-invalid @enderror"
                                  name="descripcion" rows="3">{{ old('descripcion') }}</textarea>
                        @error('descripcion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>