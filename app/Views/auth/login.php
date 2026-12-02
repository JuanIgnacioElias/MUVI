<?= view('templates/header') ?>
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <!-- Tarjeta contenedora principal -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body p-4 p-sm-5">
                    <h3 class="card-title text-center mb-4 fw-bold text-primary">Iniciar Sesión</h3>

                    <!-- Alerta de error -->
                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger rounded-3 small">
                            <?= esc(session()->getFlashdata('error')) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Alerta de éxito -->
                    <?php if (session()->getFlashdata('exito')): ?>
                        <div class="alert alert-success rounded-3 small">
                            <?= esc(session()->getFlashdata('exito')) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Formulario -->
                    <form action="<?= base_url('login') ?>" method="post">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold text-secondary">Correo electrónico</label>
                            <input type="email" name="email" id="email" class="form-control" value="<?= esc(old('email')) ?>" placeholder="nombre@correo.com" required>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold text-secondary">Contraseña</label>
                            <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold mb-3 shadow-sm">Iniciar sesión</button>
                    </form>

                    <!-- Enlace de redirección -->
                    <div class="text-center mt-3">
                        <a href="<?= base_url('register') ?>" class="text-decoration-none small text-muted">
                            ¿No tenés una cuenta? <span class="text-primary fw-semibold">Registrate</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= view('templates/footer') ?>
