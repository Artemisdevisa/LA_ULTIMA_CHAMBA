<div class="modal fade" id="modalProducto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formularioProducto" class="modal-content">
            @csrf
            <input type="hidden" name="_method" id="metodoProducto" value="POST">
            <input type="hidden" name="producto_id" id="productoId" value="{{ old('producto_id') }}">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tituloModal">Nuevo Producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control"
                               name="nombre" maxlength="100" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Código <small class="text-muted">(opcional)</small></label>
                        <input type="text" class="form-control"
                               name="codigo" maxlength="100"
                               placeholder="Se autogenera si se deja vacío">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Familia</label>
                        <select class="form-select" id="selectFamilia">
                            <option value="">Seleccionar familia...</option>
                            @foreach($familias as $familia)
                                <option value="{{ $familia->id }}">{{ $familia->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Categoría</label>
                        <select class="form-select" name="categoria_id" id="selectCategoria" required>
                            <option value="">Seleccionar categoría...</option>
                            @foreach($categorias as $categoria)
                                <option value="{{ $categoria->id }}"
                                        data-familia="{{ $categoria->familia_id }}">
                                    {{ $categoria->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Precio</label>
                        <input type="number" class="form-control"
                               name="precio" min="0" step="0.01" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Stock</label>
                        <input type="number" class="form-control"
                               name="stock" min="0" value="0" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Estado</label>
                        <select class="form-select" name="estado">
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion" rows="3"></textarea>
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