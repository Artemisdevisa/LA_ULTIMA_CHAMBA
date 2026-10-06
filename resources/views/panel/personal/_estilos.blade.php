<style>
    .etiqueta {
        display: inline-block;
        padding: .2rem .6rem;
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 600;
        line-height: 1.4;
    }

    .etiqueta-verde {
        background-color: #DCFCE7;
        color: #15803D;
    }

    .etiqueta-ambar {
        background-color: #FEF3C7;
        color: #B45309;
    }

    .etiqueta-azul {
        background-color: #DBEAFE;
        color: #1D4ED8;
    }

    .etiqueta-roja {
        background-color: #FEE2E2;
        color: #B91C1C;
    }

    .etiqueta-gris {
        background-color: #F1F5F9;
        color: var(--color-muted);
    }

    /* Cuadro con el mismo estilo que el de estado (.estado), en otros colores. */
    .estado-azul {
        background-color: #EFF6FF;
        border-color: #BFDBFE;
        color: #1D4ED8;
    }

    .estado-azul::before {
        background-color: #3B82F6;
    }

    .estado-ambar {
        background-color: #FFFBEB;
        border-color: #FDE68A;
        color: #B45309;
    }

    .estado-ambar::before {
        background-color: #F59E0B;
    }

    .estado-rojo {
        background-color: #FEF2F2;
        border-color: #FECACA;
        color: #B91C1C;
    }

    .estado-rojo::before {
        background-color: #EF4444;
    }

    .estado-gris {
        background-color: #F8FAFC;
        border-color: var(--color-border);
        color: var(--color-muted);
    }

    .estado-gris::before {
        display: none;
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

    /* ---------- Foto del personal ---------- */
    .foto-personal {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid var(--color-border);
    }

    .foto-personal-grande {
        width: 120px;
        height: 120px;
        border-radius: .75rem;
        object-fit: cover;
        border: 1px solid var(--color-border);
    }

    .foto-vacia {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: var(--color-light-bg);
        color: var(--color-muted);
    }

    /* ---------- Paginación (mismos colores que Vehículos) ---------- */
    .page-link {
        color: var(--color-dark);
        border-color: var(--color-border);
    }

    .page-link:hover {
        color: var(--color-primary);
        background-color: var(--color-primary-soft);
        border-color: var(--color-border);
    }

    .page-item.active .page-link {
        background-color: var(--color-primary);
        border-color: var(--color-primary);
        color: var(--color-white);
    }

    .page-item.disabled .page-link {
        color: var(--color-muted);
        border-color: var(--color-border);
    }
    /* ---------- Buscador de personal (sugerencias) ---------- */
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
</style>
