<section class="auth-shell">
    <form class="auth-form" method="post" action="<?= APP_BASE ?>/login">
        <?= Csrf::field() ?>
        <p class="eyebrow">Terminal de autenticação</p>
        <h1>Identificação Imperial</h1>
        <label>E-mail<input type="email" name="email" autocomplete="username" required maxlength="180"></label>
        <label>Senha<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="button button-gold" type="submit">Autenticar</button>
        <p class="auth-register-link">Ainda não tem conta? <a href="<?= APP_BASE ?>/register">Criar usuário</a></p>
    </form>
</section>
