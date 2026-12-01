<?php
/**
 * Panel del empleado.
 *
 * @var array $pagos  pagos con detalle (PagoModel::listarConDetalle)
 */
$pagos = $pagos ?? [];
?>
<?= view('templates/header', ['titulo' => 'Panel del empleado - MUVI']) ?>


<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h2 mb-1">Panel del empleado</h1>
        <p class="text-muted mb-0">Bienvenido/a, <?= esc(session()->get('name')) ?>.</p>
    </div>
    <a href="<?= base_url('/') ?>" class="btn btn-outline-secondary">← Volver a la página principal</a>
</div>


<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>


<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0">💳 Pagos y pedidos de clientes</h2>
    <span class="badge text-bg-dark"><?= count($pagos) ?> pago(s)</span>
</div>


<?= view('pagos/tabla_detalle', ['pagos' => $pagos]) ?>


<?= view('templates/footer') ?>