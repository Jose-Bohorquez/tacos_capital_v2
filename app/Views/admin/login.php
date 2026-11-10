<div class="adm-login">
    <div class="head">
        <div class="badge"><i class="fas fa-lock" aria-hidden="true"></i></div>
        <h1>Acceso administrador</h1>
        <p class="s">Tacos Capital</p>
    </div>

    <?php if ($mensaje = Session::flash('error')): ?>
        <div class="adm-flash err" role="alert"><span><?= e($mensaje) ?></span></div>
    <?php endif; ?>

    <form method="post" action="/admin/login">
        <?= csrf_field() ?>
        <div class="adm-field">
            <label for="username">Usuario</label>
            <input id="username" class="adm-input" type="text" name="username" required autofocus
                   autocomplete="username" autocapitalize="off" autocorrect="off" spellcheck="false">
        </div>
        <div class="adm-field">
            <label for="password">Contraseña</label>
            <div class="adm-pw">
                <input id="password" class="adm-input" type="password" name="password" required autocomplete="current-password">
                <button type="button" class="js-toggle-pw" data-target="password" aria-label="Mostrar contraseña" aria-pressed="false">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        <button type="submit" class="adm-btn pri">Entrar</button>
    </form>
</div>
