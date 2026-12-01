<?php
/** @var string $seccion  inicio | perfil | pagos | peliculas */
$seccion = $seccion ?? 'inicio';
$items = [
    'inicio'    => ['Mi cuenta', site_url('cliente/mi-cuenta')],
    'perfil'    => ['Editar perfil', site_url('cliente/perfil')],
    'pagos'     => ['Historial de pagos', site_url('cliente/historial-pagos')],
    'peliculas' => ['Historial de películas', site_url('cliente/historial-peliculas')],
];
?>
<ul class="nav nav-pills mb-4">
    <?php foreach ($items as $clave => [$texto, $url]): ?>
        <li class="nav-item">
            <a class="nav-link <?= $seccion === $clave ? 'active' : '' ?>" href="<?= esc($url, 'attr') ?>"><?= esc($texto) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
