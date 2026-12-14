<header class="command-header"><div><p class="eyebrow">Mesa IA-<?= str_pad((string) $selectedCampaign['id'],4,'0',STR_PAD_LEFT) ?></p><h1>Jogadores</h1><p class="command-intro">Administre somente participantes desta mesa e convites vinculados a ela.</p></div></header>

<section class="module-columns">
    <?php if (Auth::hasRole('admin')): ?>
    <section class="command-panel"><div class="command-panel-heading"><div><p class="eyebrow">Contas</p><h2>Criar conta</h2></div></div>
        <form method="post" action="<?= APP_BASE ?>/admin/players/create-user" class="module-form">
            <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
            <label>Nome<input name="name" required minlength="3" maxlength="100"></label>
            <label>E-mail<input type="email" name="email" required maxlength="180" placeholder="usuario@mestre.com"></label>
            <label>Perfil<select name="role" required><option value="player">Jogador</option><option value="mestre">Mestre</option></select></label>
            <label>Senha<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <button class="button button-gold" type="submit">Criar conta</button>
        </form>
    </section>
    <?php endif ?>
    <section class="command-panel"><div class="command-panel-heading"><div><p class="eyebrow">Participantes</p><h2>Adicionar jogador existente</h2></div></div>
        <form method="post" action="<?= APP_BASE ?>/admin/players/add" class="module-form">
            <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
            <label>E-mail da conta de jogador<input type="email" name="email" required maxlength="180"></label><button class="button button-gold" type="submit">Vincular jogador</button>
        </form>
    </section>
    <section class="command-panel"><div class="command-panel-heading"><div><p class="eyebrow">Convite</p><h2>Gerar token</h2></div></div>
        <form method="post" action="<?= APP_BASE ?>/admin/players/invite" data-invite-form>
            <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><button class="button button-outline" type="submit">Gerar convite</button>
        </form>
    </section>
</section>

<section class="command-panel module-section"><div class="command-panel-heading"><div><p class="eyebrow">Acesso à mesa atual</p><h2>Participantes vinculados</h2></div><span class="panel-tag"><?= count($players) ?> JOGADORES</span></div>
    <?php foreach ($players as $player): ?><article class="player-row"><div><strong><?= View::escape($player['name']) ?></strong><span><?= View::escape($player['email']) ?> • <?= (int) $player['character_count'] ?> personagens</span></div><small>Desde <?= View::escape(date('d/m/Y', strtotime($player['joined_at']))) ?></small>
        <form method="post" action="<?= APP_BASE ?>/admin/players/remove" onsubmit="return confirm('Remover este jogador apenas desta mesa?')"><?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="user_id" value="<?= (int) $player['id'] ?>"><button class="button button-danger" type="submit">Remover</button></form></article><?php endforeach ?>
    <?php if ($players === []): ?><p class="command-empty">Nenhum jogador vinculado. Cadastre uma conta com perfil Jogador primeiro.</p><?php endif ?>
</section>
