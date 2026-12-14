<section class="section narrow">
    <p class="eyebrow">Convite de mesa</p>
    <h1>Ingressar na campanha</h1>
    <form method="post" action="<?= APP_BASE ?>/campaign/join" class="panel-form">
        <?= Csrf::field() ?>
        <label>Código do convite<input name="token" value="<?= View::escape($token) ?>" required minlength="32" maxlength="32" pattern="[a-f0-9]{32}"></label>
        <button class="button button-gold" type="submit">Entrar na mesa</button>
    </form>
</section>
