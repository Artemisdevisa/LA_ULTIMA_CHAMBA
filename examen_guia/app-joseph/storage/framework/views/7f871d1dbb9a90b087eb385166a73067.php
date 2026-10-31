

<?php $__env->startSection('title', 'Nueva Venta'); ?>

<?php $__env->startSection('content_header'); ?>
    <h1>Nueva Venta</h1>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>

    <form method="POST" action="<?php echo e(route('ventas.store')); ?>" id="formularioVenta">
        <?php echo csrf_field(); ?>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Productos agregados</span>
                <button type="button" class="btn btn-primary btn-sm" id="btnAgregarProducto">
                    <i class="bi bi-plus-lg"></i> Agregar producto
                </button>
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
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaDetalles">
                        <tr id="filaVacia">
                            <td colspan="6" class="text-center text-muted">No hay productos agregados.</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-end fw-bold">Total:</td>
                            <td colspan="2" class="fw-bold">S/ <span id="totalVenta">0.00</span></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a href="<?php echo e(route('ventas.index')); ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-lg"></i> Registrar Venta
                </button>
            </div>
        </div>

    </form>

    <div class="modal fade" id="modalProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Agregar producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Producto</label>
                            <select class="form-select" id="selectProducto">
                                <option value="">Seleccionar producto...</option>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $productos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $producto): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($producto->id); ?>"
                                            data-precio="<?php echo e($producto->precio); ?>"
                                            data-nombre="<?php echo e($producto->nombre); ?>"
                                            data-stock="<?php echo e($producto->stock); ?>">
                                        <?php echo e($producto->nombre); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Cantidad</label>
                            <input type="number" class="form-control" id="inputCantidad" min="1" value="1">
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
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnConfirmarProducto">Agregar</button>
                </div>
            </div>
        </div>
    </div>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('js'); ?>
<script>
    const elModal = document.getElementById('modalProducto');
    const modalProducto = new bootstrap.Modal(elModal);
    const tablaDetalles = document.getElementById('tablaDetalles');
    const filaVacia = document.getElementById('filaVacia');
    const totalVenta = document.getElementById('totalVenta');
    let contador = 0;

    function cerrarModal() {
        bootstrap.Modal.getInstance(elModal).hide();
    }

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

    document.getElementById('btnConfirmarProducto').addEventListener('click', () => {
        const select = document.getElementById('selectProducto');
        const productoId = select.value;
        const nombre = select.selectedOptions[0]?.dataset.nombre;
        const precio = parseFloat(document.getElementById('inputPrecio').value);
        const cantidad = parseFloat(document.getElementById('inputCantidad').value);
        const subtotal = parseFloat(document.getElementById('inputSubtotal').value);
        const stock = select.selectedOptions[0]?.dataset.stock;

        if (!productoId || cantidad < 1 || !Number.isInteger(cantidad)) {
            Swal.fire({ icon: 'warning', title: 'Selecciona un producto y cantidad válida.' });
            return;
        }

        const filaExistente = tablaDetalles.querySelector(`tr[data-producto="${productoId}"]`);
        const cantidadEnTabla = filaExistente ? parseFloat(filaExistente.dataset.cantidad) : 0;
        const cantidadTotal = cantidadEnTabla + cantidad;

        if (cantidadTotal > parseFloat(stock)) {
            Swal.fire({ icon: 'warning', title: 'Stock insuficiente' });
            return;
        }

        if (filaExistente) {
            const cantidadActual = parseFloat(filaExistente.dataset.cantidad);
            const nuevaCantidad = cantidadActual + cantidad;
            const nuevoSubtotal = precio * nuevaCantidad;

            filaExistente.dataset.cantidad = nuevaCantidad;
            filaExistente.querySelector('.txtCantidad').textContent = nuevaCantidad;
            filaExistente.querySelector('input[name*="cantidad"]').value = nuevaCantidad;
            filaExistente.querySelector('.txtSubtotal').textContent = `S/ ${nuevoSubtotal.toFixed(2)}`;
            filaExistente.querySelector('.btn-quitar').dataset.subtotal = nuevoSubtotal.toFixed(2);

            actualizarTotal();
            cerrarModal();
            return;
        }

        filaVacia.style.display = 'none';
        contador++;

        const fila = document.createElement('tr');
        fila.id = `fila-${contador}`;
        fila.dataset.producto = productoId;
        fila.dataset.cantidad = cantidad;
        fila.innerHTML = `
            <td>${contador}</td>
            <td>${nombre}
                <input type="hidden" name="productos[${contador}][producto_id]" value="${productoId}">
            </td>
            <td class="txtCantidad">${cantidad}
                <input type="hidden" name="productos[${contador}][cantidad]" value="${cantidad}">
            </td>
            <td>S/ ${precio.toFixed(2)}</td>
            <td class="txtSubtotal">S/ ${subtotal.toFixed(2)}</td>
            <td>
                <button type="button" class="btn btn-sm btn-outline-danger btn-quitar"
                        data-fila="fila-${contador}"
                        data-subtotal="${subtotal.toFixed(2)}">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        tablaDetalles.appendChild(fila);

        actualizarTotal();
        cerrarModal();
    });

    document.addEventListener('click', e => {
        const btn = e.target.closest('.btn-quitar');
        if (btn) {
            document.getElementById(btn.dataset.fila).remove();
            actualizarTotal();
            if (tablaDetalles.querySelectorAll('tr:not(#filaVacia)').length === 0) {
                filaVacia.style.display = '';
            }
        }
    });

    function actualizarTotal() {
        let total = 0;
        tablaDetalles.querySelectorAll('.btn-quitar').forEach(btn => {
            total += parseFloat(btn.dataset.subtotal);
        });
        totalVenta.textContent = total.toFixed(2);
    }

    document.getElementById('formularioVenta').addEventListener('submit', e => {
        if (tablaDetalles.querySelectorAll('tr:not(#filaVacia)').length === 0) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', title: 'Agrega al menos un producto.' });
        }
    });

    <?php if(session('exito')): ?>
        Swal.fire({ icon: 'success', title: <?php echo json_encode(session('exito'), 15, 512) ?>, timer: 2200, showConfirmButton: false });
    <?php endif; ?>
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('adminlte::page', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\vissa\Documents\USAT\CICLO_X\TOPICOS\VISA_JOSEPH\app-joseph\resources\views/ventas/create.blade.php ENDPATH**/ ?>