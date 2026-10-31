<div class="modal fade" id="modalFotos" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="tituloModalFotos">Fotos del producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <form id="formularioFotos" class="row g-2 mb-4">
                    <?php echo csrf_field(); ?>
                    <div class="col">
                        <input type="file" multiple accept="image/*"
                               class="form-control" name="imagenes[]" required>
                        <div class="form-text">Puedes elegir varias. Máximo 2 MB cada una.</div>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload me-1"></i> Subir
                        </button>
                    </div>
                </form>

                
                <div class="row g-3" id="galeriaFotos">
                    <p class="col-12 text-center text-muted py-3" id="mensajeSinFotos">
                        Este producto aún no tiene fotos.
                    </p>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>

        </div>
    </div>
</div><?php /**PATH C:\Users\vissa\Documents\USAT\CICLO_X\TOPICOS\VISA_JOSEPH\app-joseph\resources\views/productos/_modalFotos.blade.php ENDPATH**/ ?>