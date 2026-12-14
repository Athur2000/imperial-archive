<section class="section narrow">
    <p class="eyebrow">Registro pessoal</p>
    <h1><?= View::escape($profileUser['name']) ?></h1>
    <div class="profile-grid">
        <article class="panel"><small>Papel</small><strong><?= View::escape($profileUser['role_name']) ?></strong></article>
        <article class="panel"><small>E-mail</small><strong><?= View::escape($profileUser['email']) ?></strong></article>
    </div>
    <form method="post" action="<?= APP_BASE ?>/profile/password" class="panel-form">
        <?= Csrf::field() ?>
        <label>Senha atual<input type="password" name="current_password" required></label>
        <label>Nova senha<input type="password" name="password" required minlength="8"></label>
        <label>Confirmar nova senha<input type="password" name="password_confirmation" required minlength="8"></label>
        <button class="button button-gold" type="submit">Alterar senha</button>
    </form>
</section>
