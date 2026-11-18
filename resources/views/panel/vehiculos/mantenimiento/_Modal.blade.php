<div class="modal fade" id="modalMantenimiento" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formularioMantenimiento" class="modal-content">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="mantenimiento_id" value="">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Registrar mantenimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="mant_nombre" class="form-label">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="mant_nombre" name="nombre" maxlength="100"
                           placeholder="Ej. MANT. DICIEMBRE 2026" required>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="mant_fecha_inicio" class="form-label">Fecha de inicio <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="mant_fecha_inicio" name="fecha_inicio" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="mant_fecha_fin" class="form-label">Fecha de fin <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="mant_fecha_fin" name="fecha_fin" required>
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
