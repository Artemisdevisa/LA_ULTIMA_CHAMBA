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
</style>
