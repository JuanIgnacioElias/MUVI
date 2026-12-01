<?php
/**
 * Panel del cliente: todo en una sola página.
 *
 * @var array $pagos pagos del cliente con su detalle
 * @var array $entradas pagos que incluyen entradas de una película
 */
helper('muvi');
$session = session();
?>
<?= view('templates/header', ['titulo' => 'Mi cuenta']) ?>

<!-- Se agrega padding-top (pt-5) y margen superior (mt-5) para despegarlo del header -->
<div class="container pt-5 mt-5" style="max-width: 1000px;">

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <!-- Datos de la cuenta -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h1 class="h3">¡Hola, <?= esc($session->get('name')) ?> <?= esc($session->get('last_name')) ?>!</h1>
            <p class="text-muted">Bienvenido a tu panel de usuario.</p>
            <hr>
            <p class="mb-3"><strong>Tu email:</strong> <?= esc($session->get('email')) ?></p>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('cliente/perfil') ?>" class="btn btn-outline-primary">✏️ Editar perfil</a>
                <a href="<?= site_url('logout') ?>" class="btn btn-outline-danger ms-auto">Cerrar sesión</a>
            </div>
        </div>
    </div> <!-- <- Este cierre faltaba aquí para separar la tarjeta de datos del historial -->

    <!-- Historial de películas -->
    <h2 class="h4 mb-3">🎬 Historial de películas</h2>
    <div class="card shadow-sm mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Película</th>
                        <th>Función</th>
                        <th>Entradas</th>
                        <th>Butacas</th>
                        <th>Comprado el</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (! empty($entradas)): ?>
                        <?php foreach ($entradas as $pago): ?>
                            <?php $funcion = $pago['funcion'] ?? $pago['fecha_funcion'] ?? 'Función confirmada'; ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($pago['pelicula']) ?></td>
                                <td><?= $funcion !== '' ? esc($funcion) : '<span class="text-muted">Función ya no disponible</span>' ?></td>
                                <td><?= (int) $pago['entradas_cantidad'] ?></td>
                                <td><?= ! empty($pago['butacas']) ? esc($pago['butacas']) : '—' ?></td>
                                <td class="text-nowrap"><?= esc(fecha_cine($pago['created_at'] ?? null)) ?></td>
                                <td><span class="badge text-bg-<?= esc(clase_estado_pago($pago['estado'] ?? null), 'attr') ?>"><?= esc($pago['estado']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Todavía no compraste entradas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?= view('templates/footer') ?>
