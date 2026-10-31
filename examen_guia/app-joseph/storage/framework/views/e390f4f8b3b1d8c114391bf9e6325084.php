

<?php $__env->startSection('title', 'Ventas'); ?>

<?php $__env->startSection('content_header'); ?>
    <h1>Lista de Ventas</h1>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold">Lista de Ventas</span>
            <a href="<?php echo e(route('ventas.create')); ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Nueva Venta
            </a>
        </div>
        <div class="card-body">
            <table id="tablaVentas" class="table table-bordered table-hover w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>N° Venta</th>
                        <th>Fecha</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('js'); ?>
<script>
    $('#tablaVentas').DataTable({
        processing: true,
        serverSide: false,
        ajax: '<?php echo e(route("ventas.index")); ?>',
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
        },
        columns: [
            { data: 'DT_RowIndex', orderable: false },
            { data: 'numero' },
            { data: 'fecha' },
            { data: 'total' },
            { data: 'estado', orderable: false },
            { data: 'acciones', orderable: false },
        ]
    });

    $(document).on('submit', '.frmAnular', function(e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: '¿Anular venta?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, anular',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#f59e0b',
        }).then(resultado => {
            if (resultado.isConfirmed) form.submit();
        });
    });

    $(document).on('submit', '.frmEliminar', function(e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: '¿Eliminar venta?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#DC2626',
        }).then(resultado => {
            if (resultado.isConfirmed) form.submit();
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
<?php echo $__env->make('adminlte::page', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\vissa\Documents\USAT\CICLO_X\TOPICOS\VISA_JOSEPH\app-joseph\resources\views/ventas/index.blade.php ENDPATH**/ ?>