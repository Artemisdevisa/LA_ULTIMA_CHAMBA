

<?php $__env->startSection('title', 'Detalle de Venta'); ?>

<?php $__env->startSection('content_header'); ?>
    <h1>Detalle de Venta</h1>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>

    <div class="card mb-3">
        <div class="card-header">
            <h5 class="fw-bold mb-0">Información de la Venta</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <label class="text-muted">N° Venta</label>
                    <p class="fw-bold"><?php echo e($venta->numero); ?></p>
                </div>
                <div class="col-md-3">
                    <label class="text-muted">Fecha</label>
                    <p class="fw-bold"><?php echo e($venta->fecha); ?></p>
                </div>
                <div class="col-md-3">
                    <label class="text-muted">Estado</label>
                    <p>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($venta->estado == 1): ?>
                            <span class="badge bg-success">Registrada</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Anulada</span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </p>
                </div>
                <div class="col-md-3">
                    <label class="text-muted">Total</label>
                    <p class="fw-bold text-success fs-4">S/ <?php echo e(number_format($venta->total, 2)); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold">Productos agregados</span>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($venta->estado == 1): ?>
                <button type="button" class="btn btn-primary btn-sm" id="btnAgregarProducto">
                    <i class="bi bi-plus-lg"></i> Agregar producto
                </button>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio Unit.</th>
                        <th>Subtotal</th>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($venta->estado == 1): ?>
                            <th>Acciones</th>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $venta->detalles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $detalle): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($loop->iteration); ?></td>
                            <td><?php echo e($detalle->producto->nombre); ?></td>
                            <td><?php echo e($detalle->cantidad); ?></td>
                            <td>S/ <?php echo e(number_format($detalle->precio_unitario, 2)); ?></td>
                            <td>S/ <?php echo e(number_format($detalle->subtotal, 2)); ?></td>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($venta->estado == 1): ?>
                                <td>
                                    <form method="POST"
                                          action="/ventas/detalle/<?php echo e($detalle->id); ?>"
                                          id="formDetalle<?php echo e($detalle->id); ?>">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger btn-quitar"
                                                data-form="formDetalle<?php echo e($detalle->id); ?>"
                                                data-nombre="<?php echo e($detalle->producto->nombre); ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No hay productos.</td>
                        </tr>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-end fw-bold">Total:</td>
                        <td colspan="2" class="fw-bold">S/ <?php echo e(number_format($venta->total, 2)); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-footer">
            <a href="<?php echo e(route('ventas.index')); ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($venta->estado == 1): ?>
    <div class="modal fade" id="modalProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Agregar producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="/ventas/<?php echo e($venta->id); ?>/detalle" id="formAgregar">
                        <?php echo csrf_field(); ?>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Producto</label>
                                <select class="form-select" name="producto_id" id="selectProducto" required>
                                    <option value="">Seleccionar producto...</option>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $productos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $producto): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($producto->id); ?>"
                                                data-precio="<?php echo e($producto->precio); ?>">
                                            <?php echo e($producto->nombre); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Cantidad</label>
                                <input type="number" class="form-control" name="cantidad" id="inputCantidad" min="1" value="1" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Precio Unitario</label>
                                <input type="number" class="form-control" id="inputPrecio" readonly>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Subtotal</label>
                                <input type="number" class="form-control" id="inputSubtotal" readonly>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnConfirmarAgregar">Agregar</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('js'); ?>
<script>
    <?php if($venta->estado == 1): ?>
    const modalProducto = new bootstrap.Modal('#modalProducto');

    document.getElementById('btnAgregarProducto').addEventListener('click', () => {
        document.getElementById('selectProducto').value = '';
        document.getElementById('inputCantidad').value = 1;
        document.getElementById('inputPrecio').value = '';
        document.getElementById('inputSubtotal').value = '';
        modalProducto.show();
    });

    document.getElementById('selectProducto').addEventListener('change', calcularSubtotal);
    document.getElementById('inputCantidad').addEventListener('input', calcularSubtotal);

    function calcularSubtotal() {
        const select = document.getElementById('selectProducto');
        const precio = parseFloat(select.selectedOptions[0]?.dataset.precio ?? 0);
        const cantidad = parseFloat(document.getElementById('inputCantidad').value ?? 0);
        document.getElementById('inputPrecio').value = precio.toFixed(2);
        document.getElementById('inputSubtotal').value = (precio * cantidad).toFixed(2);
    }

    document.getElementById('btnConfirmarAgregar').addEventListener('click', () => {
        const productoId = document.getElementById('selectProducto').value;
        const cantidad = document.getElementById('inputCantidad').value;

        if (!productoId || cantidad < 1) {
            Swal.fire({ icon: 'warning', title: 'Selecciona un producto y cantidad válida.' });
            return;
        }

        modalProducto.hide();
        setTimeout(() => {
            document.getElementById('formAgregar').submit();
        }, 300);
    });

    document.querySelectorAll('.btn-quitar').forEach(btn => {
        btn.addEventListener('click', () => {
            Swal.fire({
                title: '¿Quitar producto?',
                text: `Se quitará "${btn.dataset.nombre}" de la venta.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, quitar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#DC2626',
            }).then(resultado => {
                if (resultado.isConfirmed) {
                    document.getElementById(btn.dataset.form).submit();
                }
            });
        });
    });
    <?php endif; ?>

    <?php if(session('exito')): ?>
        Swal.fire({ icon: 'success', title: <?php echo json_encode(session('exito'), 15, 512) ?>, timer: 2200, showConfirmButton: false });
    <?php endif; ?>

    <?php if(session('error')): ?>
        Swal.fire({ icon: 'error', title: <?php echo json_encode(session('error'), 15, 512) ?> });
    <?php endif; ?>
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('adminlte::page', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\vissa\Documents\USAT\CICLO_X\TOPICOS\VISA_JOSEPH\app-joseph\resources\views/ventas/show.blade.php ENDPATH**/ ?>