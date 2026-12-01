<?php
/** @var array $entradas  pagos del cliente que incluyen entradas de una película */
helper('muvi');
?>
<?= view('templates/header', ['titulo' => 'Historial de películas']) ?>

<div class="container" style="max-width: 1000px;">
    <?= view('cliente/_menu', ['seccion' => 'peliculas']) ?>

    <h1 class="h4 mb-3">🎬 Historial de películas</h1>

    <div class="card shadow-sm">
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
                        <tr>
                            <td class="fw-semibold"><?= esc($pago['pelicula']) ?></td>
                            <td>
                                <?php $funcion = funcion_texto($pago); ?>
                                <?= $funcion !== '' ? esc($funcion) : '<span class="text-muted">Función ya no disponible</span>' ?>
                            </td>
                            <td><?= (int) $pago['entradas_cantidad'] ?></td>
                            <td><?= ! empty($pago['butacas']) ? esc($pago['butacas']) : '—' ?></td>
                            <td class="text-nowrap"><?= esc(fecha_cine($pago['created_at'] ?? null)) ?></td>
                            <td><span class="badge text-bg-<?= esc(clase_estado_pago($pago['estado'] ?? null), 'attr') ?>"><?= esc($pago['estado']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Todavía no compraste entradas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= view('templates/footer') ?>
