<?php
/**
 * Comprobantes de compra.
 *
 * @var array $pagos      compras del usuario logueado (PagoModel::listarConDetalle)
 * @var int   $idNuevo    id del pago recién hecho (se resalta), 0 si no hay
 */
helper('muvi');
$pagos = $pagos ?? [];
?>
<?= view('templates/header', ['titulo' => 'Mis compras']) ?>


<style>
    @media print {
        nav, footer, .no-print { display: none !important; }
        .comprobante { break-inside: avoid; box-shadow: none !important; }
    }
</style>


<div class="container" style="margin-top: 50px; max-width: 800px;">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h1 class="h3 mb-0">🧾 Mis compras</h1>
    </div>


    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success no-print"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success no-print"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>


    <?php if (empty($pagos)): ?>
        <div class="card card-body text-center text-muted py-5">
            <p class="mb-3">Todavía no hay compras registradas.</p>
            <div><a href="<?= site_url('funcion') ?>" class="btn btn-primary">Elegir una función</a></div>
        </div>
    <?php endif; ?>


    <?php foreach ($pagos as $pago): ?>
        <?php
        $esNuevo   = $idNuevo > 0 && (int) $pago['id_pago'] === $idNuevo;
        $cantidad  = (int) ($pago['entradas_cantidad'] ?? 0);
        $tieneEntr = ! empty($pago['pelicula']) && $cantidad > 0;
        $precioEnt = $pago['entrada_precio'] ?? null;
        $combos    = $pago['combos'] ?? [];
        $funcion   = funcion_texto($pago);
        ?>
        <div class="card shadow-sm mb-4 comprobante <?= $esNuevo ? 'border-success border-2' : '' ?>">
            <div class="card-header d-flex justify-content-between align-items-center bg-dark text-white">
                <span class="fw-bold">Comprobante N° <?= str_pad((string) (int) $pago['id_pago'], 6, '0', STR_PAD_LEFT) ?>
                    <?php if ($esNuevo): ?><span class="badge text-bg-success ms-2">Nuevo</span><?php endif; ?>
                </span>
                <span class="small"><?= esc(fecha_cine($pago['created_at'] ?? null)) ?></span>
            </div>


            <div class="card-body">
                <?php if ($tieneEntr): ?>
                    <h2 class="h6 text-secondary text-uppercase">Entradas</h2>
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="fw-semibold">🎬 <?= esc($pago['pelicula']) ?></div>
                            <?php if ($funcion !== ''): ?><div class="small text-muted"><?= esc($funcion) ?></div><?php endif; ?>
                            <?php if (! empty($pago['butacas'])): ?><div class="small">Butacas: <?= esc($pago['butacas']) ?></div><?php endif; ?>
                        </div>
                        <div class="text-end text-nowrap">
                            <?= $cantidad ?> × <?= $precioEnt !== null ? esc(dinero($precioEnt)) : '' ?>
                            <?php if ($precioEnt !== null): ?>
                                <div class="fw-semibold"><?= esc(dinero($cantidad * (float) $precioEnt)) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>


                <?php if (! empty($combos)): ?>
                    <h2 class="h6 text-secondary text-uppercase mt-3">Comida</h2>
                    <?php foreach ($combos as $combo): ?>
                        <div class="d-flex justify-content-between">
                            <div>🍿 <?= (int) $combo['cantidad'] ?> × <?= esc($combo['comida']) ?> + <?= esc($combo['bebida']) ?></div>
                            <div class="text-nowrap"><?= esc(dinero((int) $combo['cantidad'] * (float) $combo['precio'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>


                <?php if (! $tieneEntr && empty($combos)): ?>
                    <p class="text-muted mb-0">Detalle no disponible para esta compra.</p>
                <?php endif; ?>
            </div>


            <div class="card-footer d-flex justify-content-between align-items-center">
                <div class="small">
                    <?= esc($pago['metodo_pago']) ?>
                    · <span class="badge text-bg-<?= esc(clase_estado_pago($pago['estado'] ?? null), 'attr') ?>"><?= esc($pago['estado']) ?></span>
                </div>
                <div class="fs-5 fw-bold">Total: <?= esc(dinero($pago['monto'])) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>


<?= view('templates/footer') ?>