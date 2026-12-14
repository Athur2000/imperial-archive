<section class="section player-dashboard">
    <div class="section-heading">
        <div><p class="eyebrow">Acesso de participante</p><h1>Minhas campanhas</h1></div>
        <a class="button button-outline" href="<?= APP_BASE ?>/campaign/join">Usar convite</a>
    </div>
    <?php if ($campaigns === []): ?>
        <section class="command-empty-state player-empty">
            <span class="empty-seal">IA</span><p class="eyebrow">Nenhuma mesa vinculada</p>
            <h2>Entre em uma campanha</h2><p>Peça ao mestre um convite de uso único para acessar sua mesa.</p>
            <a class="button button-gold" href="<?= APP_BASE ?>/campaign/join">Inserir convite</a>
        </section>
    <?php else: ?>
        <div class="player-campaign-grid">
            <?php foreach ($campaigns as $campaign): ?>
                <article class="command-panel player-campaign-card">
                    <div class="command-status"><i></i><?= View::escape($campaign['status']) ?></div>
                    <h2><?= View::escape($campaign['name']) ?></h2>
                    <p class="entity-description"><?= View::escape($campaign['description'] ?: 'Nenhuma descrição cadastrada.') ?></p>
                    <div class="player-campaign-meta"><span>Mestre: <b><?= View::escape($campaign['game_master_name']) ?></b></span><span>Fichas: <b><?= (int) $campaign['character_count'] ?></b></span></div>
                    <?php $characters = $charactersByCampaign[(int) $campaign['id']] ?? []; ?>
                    <?php if ($characters !== []): ?><div class="player-character-list"><?php foreach ($characters as $character): ?>
                        <article><strong><?= View::escape($character['name']) ?></strong><span><?= View::escape($character['faction_name'] ?? 'Sem facção') ?></span><small><?= View::escape($character['status']) ?> • ficha <?= View::escape($character['approval_status']) ?></small></article>
                    <?php endforeach ?></div><?php endif ?>
                    <a class="button button-gold" href="<?= APP_BASE ?>/player/campaign?campaign_id=<?= (int) $campaign['id'] ?>"><?= (int) $campaign['character_count'] === 0 ? 'Criar minha ficha' : 'Abrir minha mesa' ?></a>
                </article>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
