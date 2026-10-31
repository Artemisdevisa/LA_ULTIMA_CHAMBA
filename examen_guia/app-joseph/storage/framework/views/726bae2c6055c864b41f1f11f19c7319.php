

<?php $__env->startSection('title', 'Productos'); ?>

<?php $__env->startSection('content_header'); ?>
    <h1>Productos</h1>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold">Lista de Productos</span>
            <button type="button" class="btn btn-primary btn-sm" id="btnNuevoProducto">
                <i class="bi bi-plus-lg"></i> Nuevo Producto
            </button>
        </div>
        <div class="card-body">
            <table id="tablaProductos" class="table table-bordered table-hover w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Foto</th>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Familia</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Fotos</th>
                        <th>Editar</th>
                        <th>Eliminar</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $productos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $producto): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="modal fade" id="modalFotos<?php echo e($producto->id); ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Fotos de <?php echo e($producto->nombre); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="/productos/<?php echo e($producto->id); ?>/fotos"
                              enctype="multipart/form-data" class="row g-2 mb-4">
                            <?php echo csrf_field(); ?>
                            <div class="col">
                                <input type="file" name="imagenes[]" multiple
                                       accept="image/*" class="form-control" required>
                                <div class="form-text">Puedes elegir varias. Máximo 2 MB cada una.</div>
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-upload"></i> Subir
                                </button>
                            </div>
                        </form>
                        <div class="row g-3">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $producto->fotos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $foto): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <div class="col-6 col-md-4">
                                    <img src="<?php echo e(asset('storage/'.$foto->url_foto)); ?>"
                                         class="img-fluid rounded <?php echo e($foto->perfil ? 'border border-warning border-3' : 'border'); ?>"
                                         style="width:100%; height:150px; object-fit:cover; cursor:zoom-in;"
                                         onclick="window.open('<?php echo e(asset('storage/'.$foto->url_foto)); ?>', '_blank')">
                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <span class="badge <?php echo e($foto->perfil ? 'bg-warning text-dark' : 'bg-secondary'); ?>">
                                            <?php echo e($foto->perfil ? '⭐ Principal' : 'No principal'); ?>

                                        </span>
                                        <div class="d-flex gap-1">
                                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$foto->perfil): ?>
                                                <form method="POST" action="/fotos/<?php echo e($foto->id); ?>/perfil">
                                                    <?php echo csrf_field(); ?>
                                                    <?php echo method_field('PUT'); ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-warning">
                                                        <i class="bi bi-star"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                            <form method="POST" action="/fotos/<?php echo e($foto->id); ?>"
                                                  id="formFoto<?php echo e($foto->id); ?>">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger btn-eliminar-foto"
                                                        data-form="formFoto<?php echo e($foto->id); ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <p class="col-12 text-center text-muted py-3">
                                    Este producto aún no tiene fotos.
                                </p>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php echo $__env->make('productos._modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <script>
        const categoriasData = <?php echo json_encode($categorias->map(fn($c) => [
            'id' => $c->id,
            'nombre' => $c->nombre,
            'familia_id' => $c->familia_id,
        ])); ?>;
    </script>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('js'); ?>
<script>
    const tabla = $('#tablaProductos').DataTable({
        processing: true,
        serverSide: false,
        ajax: '<?php echo e(route("productos.index")); ?>',
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false },
            { data: 'foto', orderable: false },
            { data: 'codigo' },
            { data: 'nombre' },
            { data: 'familia' },
            { data: 'categoria' },
            { data: 'precio' },
            { data: 'stock' },
            { data: 'fotos', orderable: false },
            { data: 'editar', orderable: false },
            { data: 'eliminar', orderable: false },
        ]
    });

    $('#tablaProductos').on('click', '.btnFotos', function() {
        const id = $(this).data('id');
        const modal = new bootstrap.Modal(document.getElementById(`modalFotos${id}`));
        modal.show();
    });

    const modalProducto = new bootstrap.Modal('#modalProducto');
    const formulario = document.getElementById('formularioProducto');
    const selectFamilia = document.getElementById('selectFamilia');
    const selectCategoria = document.getElementById('selectCategoria');

    function poblarCategorias(familiaId = null, categoriaSeleccionada = null) {
        selectCategoria.innerHTML = '<option value="">Seleccionar categoría...</option>';
        categoriasData.forEach(c => {
            if (!familiaId || c.familia_id == familiaId) {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.text = c.nombre;
                opt.dataset.familia = c.familia_id;
                if (categoriaSeleccionada && c.id == categoriaSeleccionada) {
                    opt.selected = true;
                }
                selectCategoria.appendChild(opt);
            }
        });
    }

    selectFamilia.addEventListener('change', () => {
        poblarCategorias(selectFamilia.value || null);
    });

    document.getElementById('btnNuevoProducto').addEventListener('click', () => {
        formulario.reset();
        poblarCategorias();
        selectFamilia.value = '';
        formulario.action = <?php echo json_encode(route('productos.store'), 15, 512) ?>;
        document.getElementById('metodoProducto').value = 'POST';
        document.getElementById('productoId').value = '';
        document.getElementById('tituloModal').textContent = 'Nuevo Producto';
        modalProducto.show();
    });

    $('#tablaProductos').on('click', '.btnEditar', function() {
        const id = $(this).data('id');
        fetch(`/productos/${id}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            formulario.reset();
            poblarCategorias(null, data.categoria_id);
            formulario.action = `/productos/${id}`;
            document.getElementById('metodoProducto').value = 'PUT';
            document.getElementById('productoId').value = id;
            document.getElementById('tituloModal').textContent = 'Editar Producto';
            document.querySelector('#formularioProducto [name="nombre"]').value = data.nombre ?? '';
            document.querySelector('#formularioProducto [name="codigo"]').value = data.codigo ?? '';
            document.querySelector('#formularioProducto [name="precio"]').value = data.precio ?? '';
            document.querySelector('#formularioProducto [name="stock"]').value = data.stock ?? '0';
            document.querySelector('#formularioProducto [name="estado"]').value = data.estado ?? '1';
            document.querySelector('#formularioProducto [name="descripcion"]').value = data.descripcion ?? '';
            modalProducto.show();
        });
    });

    $('#tablaProductos').on('submit', '.frmEliminar', function(e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: '¿Eliminar producto?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#DC2626',
        }).then(resultado => {
            if (resultado.isConfirmed) form.submit();
        });
    });

    formulario.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(formulario);

        fetch(formulario.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: formData,
        })
        .then(async r => {
            const data = await r.json();
            if (!r.ok) {
                const errores = data.errors ?? {};
                const primerError = Object.values(errores)[0]?.[0] ?? data.message ?? 'Error al guardar.';
                Swal.fire({ icon: 'error', title: primerError });
                return;
            }
            modalProducto.hide();
            tabla.ajax.reload();
            Swal.fire({ icon: 'success', title: data.message, timer: 2200, showConfirmButton: false }).then(()=> location.reload());
        });
    });

    document.querySelectorAll('.btn-eliminar-foto').forEach(btn => {
        btn.addEventListener('click', e => {
            e.preventDefault();
            const formId = btn.dataset.form;
            Swal.fire({
                title: '¿Eliminar foto?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#DC2626',
            }).then(resultado => {
                if (resultado.isConfirmed) document.getElementById(formId).submit();
            });
        });
    });

    <?php if(session('exito')): ?>
        Swal.fire({ icon: 'success', title: <?php echo json_encode(session('exito'), 15, 512) ?>, timer: 2200, showConfirmButton: false });
    <?php endif; ?>

    <?php if(session('error')): ?>
        Swal.fire({ icon: 'error', title: <?php echo json_encode(session('error'), 15, 512) ?> });
    <?php endif; ?>
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('adminlte::page', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\vissa\Documents\USAT\CICLO_X\TOPICOS\VISA_JOSEPH\app-joseph\resources\views/productos/index.blade.php ENDPATH**/ ?>