<style>
    .etiqueta {
        display: inline-block;
        padding: .2rem .6rem;
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 600;
        line-height: 1.4;
    }

    .etiqueta-azul {
        background-color: #DBEAFE;
        color: #1D4ED8;
    }

    .etiqueta-verde {
        background-color: #DCFCE7;
        color: #15803D;
    }

    .etiqueta-ambar {
        background-color: #FEF3C7;
        color: #B45309;
    }

    .etiqueta-gris {
        background-color: #F1F5F9;
        color: var(--color-muted);
    }

    /* ---------- Tabla ---------- */
    .tabla-panel {
        --bs-table-hover-bg: var(--color-light-bg);
        margin-bottom: 0;
    }

    .tabla-panel thead th {
        background-color: var(--color-light-bg);
        color: var(--color-dark);
        font-weight: 700;
        font-size: .75rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        white-space: nowrap;
        border-bottom: 1px solid var(--color-border);
    }

    .tabla-panel th,
    .tabla-panel td {
        border-color: var(--color-border);
        vertical-align: middle;
        padding-top: .85rem;
        padding-bottom: .85rem;
    }

    .tabla-panel tbody tr:last-child td {
        border-bottom: 0;
    }

    /* ---------- Combobox de personal (input + lista propia) ---------- */
    .lista-sugerencias {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 20;
        margin-top: .25rem;
        max-height: 220px;
        overflow-y: auto;
        background-color: var(--color-white);
        border: 1px solid var(--color-border);
        border-radius: .5rem;
        box-shadow: 0 .5rem 1rem rgba(15, 23, 42, .1);
    }

    .lista-sugerencias button {
        display: block;
        width: 100%;
        padding: .5rem .85rem;
        text-align: left;
        background: none;
        border: 0;
        font-size: .9rem;
    }

    .lista-sugerencias button:hover,
    .lista-sugerencias button:focus {
        background-color: var(--color-light-bg);
    }

    /* ---------- Botón para mostrar/ocultar contraseña ---------- */
    .campo-password .form-control {
        padding-right: 2.75rem;
    }

    .btn-ojo {
        position: absolute;
        right: .4rem;
        top: 50%;
        transform: translateY(-50%);
        border: 0;
        background-color: transparent;
        color: var(--color-muted);
        padding: .35rem .5rem;
        line-height: 1;
    }

    .btn-ojo:hover,
    .btn-ojo:focus {
        color: var(--color-primary);
        background-color: transparent;
    }
</style>
