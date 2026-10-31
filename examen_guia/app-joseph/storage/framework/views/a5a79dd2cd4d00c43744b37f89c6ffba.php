

<?php $__env->startSection('title', 'Categorías'); ?>

<?php $__env->startSection('content_header'); ?>
    <h1>Categorías</h1>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold">Lista de Categorías</span>
            <button type="button" class="btn btn-primary btn-sm" id="btnNuevaCategoria">
                <i class="bi bi-plus-lg"></i> Nueva Categoría
            </button>
        </div>
        <div class="card-body">
            <table id="tablaCategorias" class="table table-bordered table-hover w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Logo</th>
                        <th>Nombre</th>
                        <th>Familia</th>
                        <th>Descripción</th>
                        <th>Editar</th>
                        <th>Eliminar</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <?php echo $__env->make('categorias._modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('js'); ?>
<script>
    const tabla = $('#tablaCategorias').DataTable({
        processing: true,
        serverSide: false,
        ajax: '<?php echo e(route("categorias.index")); ?>',
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false },
            { data: 'logo', orderable: false },
            { data: 'nombre' },
            { data: 'familia' },
            { data: 'descripcion' },
            { data: 'editar', orderable: false },
            { data: 'eliminar', orderable: false },
        ]
    });

    const modalCategoria = new bootstrap.Modal('#modalCategoria');
    const formulario = document.getElementById('formularioCategoria');

    document.getElementById('btnNuevaCategoria').addEventListener('click', () => {
        formulario.reset();
        formulario.action = <?php echo json_encode(route('categorias.store'), 15, 512) ?>;
        document.getElementById('metodoCategoria').value = 'POST';
        document.getElementById('categoriaId').value = '';
        document.getElementById('tituloModal').textContent = 'Nueva Categoría';
        modalCategoria.show();
    });

    $('#tablaCategorias').on('click', '.btnEditar', function() {
        const id = $(this).data('id');
        fetch(`/categorias/${id}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            formulario.reset();
            formulario.action = `/categorias/${id}`;
            document.getElementById('metodoCategoria').value = 'PUT';
            document.getElementById('categoriaId').value = id;
            document.getElementById('tituloModal').textContent = 'Editar Categoría';
            document.querySelector('#formularioCategoria [name="nombre"]').value = data.nombre ?? '';
            document.querySelector('#formularioCategoria [name="descripcion"]').value = data.descripcion ?? '';
            document.querySelector('#formularioCategoria [name="familia_id"]').value = data.familia_id ?? '';
            modalCategoria.show();
        });
    });

    $('#tablaCategorias').on('submit', '.frmEliminar', function(e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: '¿Eliminar categoría?',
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
            modalCategoria.hide();
            tabla.ajax.reload();
            Swal.fire({ icon: 'success', title: data.message, timer: 2200, showConfirmButton: false });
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
<?php echo $__env->make('adminlte::page', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\vissa\Documents\USAT\CICLO_X\TOPICOS\VISA_JOSEPH\app-joseph\resources\views/categorias/index.blade.php ENDPATH**/ ?>