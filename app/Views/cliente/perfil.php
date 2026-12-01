<?php
/** @var array $usuario  fila de users (name, last_name, email, cuil) */
$valor = static fn (string $campo): string => (string) (old($campo) ?? $usuario[$campo] ?? '');
?>
<?= view('templates/header', ['titulo' => 'Editar perfil']) ?>

<div class="container" style="max-width: 700px;">
    <p><a href="<?= site_url('cliente/mi-cuenta') ?>">← Volver a mi cuenta</a></p>

    <?php if (session()->getFlashdata('exito')): ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('exito')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('errores')): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                <?php foreach ((array) session()->getFlashdata('errores') as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?= site_url('cliente/perfil') ?>" method="post" class="card card-body shadow-sm">
        <?= csrf_field() ?>
        <h1 class="h4 mb-3">Editar perfil</h1>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="name" class="form-label">Nombre</label>
                <input type="text" id="name" name="name" class="form-control" maxlength="100"
                       value="<?= esc($valor('name'), 'attr') ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label for="last_name" class="form-label">Apellido</label>
                <input type="text" id="last_name" name="last_name" class="form-control" maxlength="100"
                       value="<?= esc($valor('last_name'), 'attr') ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control" maxlength="150"
                   value="<?= esc($valor('email'), 'attr') ?>" required>
        </div>

        <div class="mb-3">
            <label for="cuil" class="form-label">CUIL (11 dígitos)</label>
            <input type="text" id="cuil" name="cuil" class="form-control" inputmode="numeric"
                   pattern="[0-9]{11}" maxlength="11" value="<?= esc($valor('cuil'), 'attr') ?>" required>
        </div>

        <hr>
        <h2 class="h6 text-secondary">Cambiar contraseña <small class="text-muted">(dejalo vacío para mantener la actual)</small></h2>

        <div class="mb-3">
            <label for="current_password" class="form-label">Contraseña actual</label>
            <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password">
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="new_password" class="form-label">Nueva contraseña (mín. 8 caracteres)</label>
                <input type="password" id="new_password" name="new_password" class="form-control" autocomplete="new-password">
            </div>
            <div class="col-md-6 mb-3">
                <label for="confirm_password" class="form-label">Repetir nueva contraseña</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" autocomplete="new-password">
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
            <a href="<?= site_url('cliente/mi-cuenta') ?>" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?= view('templates/footer') ?>
