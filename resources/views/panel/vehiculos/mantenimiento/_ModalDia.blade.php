<div class="modal fade" id="modalDia" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formularioDia" class="modal-content" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="dia_id" value="">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">Actualizar día de mantenimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label for="dia_fecha" class="form-label">Fecha</label>
                    <input type="date" class="form-control" id="dia_fecha" name="fecha" readonly>
                </div>

                <div class="mb-3">
                    <label for="dia_observacion" class="form-label">Observación <span class="texto-suave fw-normal">(opcional)</span></label>
                    <textarea class="form-control" id="dia_observacion" name="observacion" rows="3" maxlength="500"
                              placeholder="Ej. Todo conforme"></textarea>
                </div>

                <div class="mb-3">
                    <label for="dia_imagen" class="form-label">Imagen <span class="texto-suave fw-normal">(JPG, PNG o WEBP, máximo 2 MB)</span></label>
                    <input type="file" class="form-control" id="dia_imagen" name="imagen" accept="image/png,image/jpeg,image/webp">
                    <img id="dia_vista_previa" class="d-none mt-2 rounded border" alt="Vista previa de la imagen" width="120" style="object-fit: cover;">
                </div>

                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" id="dia_realizado" name="realizado" value="1">
                    <label class="form-check-label" for="dia_realizado">Mantenimiento realizado</label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-neutro" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-verde">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
