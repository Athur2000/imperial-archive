<section class="section narrow auth-register-page">
    <div class="section-heading auth-register-heading"><div><p class="eyebrow">Cadastro de participante</p><h1>Criar conta de jogador</h1></div></div>
    <form method="post"     action="<?= APP_BASE ?>/register" class="panel-form">
        <?= Csrf::field() ?>
        <label>Nome completo<input name="name" required maxlength="100"></label>
        <label>E-mail<input type="email" name="email" required maxlength="180" placeholder="usuario@jogador.com"></label>
        <p class="auth-password-hint"><strong>Exemplos de contas:</strong> jogador: <code>usuario@jogador.com</code>. Mestre: <code>usuario@mestre.com</code>. E-mails terminados em <code>@mestre.com</code> criam uma conta mestre; os demais criam uma conta de jogador.</p>
        <label>Senha<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <p class="auth-password-hint">Use pelo menos 8 caracteres, com uma letra maiúscula, uma minúscula e um número. O e-mail precisa ser único.</p>
        <button class="button button-gold" type="submit">Criar conta</button>
        <p class="auth-register-link"><a href="<?= APP_BASE ?>/login">Voltar ao login</a></p>
    </form>
</section>
