<section class="hero">
    <div class="hero-grid">
        <div>
            <p class="eyebrow">Arquivo do Administratum • Milênio 41</p>
            <h1>Na escuridão do futuro distante, existe apenas guerra.</h1>
            <p class="hero-quote">Em nome do Imperador da Humanidade, cada vida é um sacrifício. Cada batalha, um dever. Cada vitória, uma esperança.</p>
            <div class="hero-actions">
                <a class="button button-gold" href="<?= APP_BASE ?>/factions">Consultar facções</a>
                <?php if (Auth::check()): ?>
                    <a class="button button-outline" href="<?= APP_BASE ?>/<?= Auth::hasRole('admin','mestre') ? 'admin' : 'player' ?>">Acessar o sistema</a>
                <?php else: ?>
                    <a class="button button-outline" href="<?= APP_BASE ?>/login">Acessar o sistema</a>
                <?php endif ?>
            </div>
        </div>
        <div class="warhorn" aria-hidden="true">
            <span>☠</span>
            <small>CLASSIFICADO<br>SELO IMPERIAL</small>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Introdução ao universo</p>
            <h2>A Humanidade em sua noite eterna</h2>
        </div>
    </div>
    <div class="lore-grid">
        <article class="lore-card"><span>01</span><h3>Imperium da Humanidade</h3><p>Um estado galáctico gigantesco, sustentado pela guerra, pela fé e pelo dever absoluto.</p></article>
        <article class="lore-card"><span>02</span><h3>O Imperador</h3><p>O soberano eterno da Humanidade, mantido no Trono Dourado por incontáveis vidas.</p></article>
        <article class="lore-card"><span>03</span><h3>A ameaça do Caos</h3><p>Deuses ruinosos e legiões traidoras aguardam além da matéria, moldando destino e corrupção.</p></article>
    </div>
</section>

<section class="section factions-preview">
    <div class="section-heading">
        <div><p class="eyebrow">Enciclopédia registrada</p><h2>Facções conhecidas</h2></div>
        <a class="text-link" href="<?= APP_BASE ?>/factions">Ver todas →</a>
    </div>
    <div class="faction-grid">
        <?php foreach ($factions as $faction): ?>
            <a class="faction-card" href="<?= APP_BASE ?>/faction?id=<?= (int) $faction['id'] ?>">
                <?php if (!empty($faction['image_path'])): ?>
                    <img class="portrait-placeholder portrait-image<?= $faction['name'] === 'Adeptus Custodes' ? ' portrait-custodes' : (in_array($faction['name'], ['Astra Militarum', 'Thousand Sons'], true) ? ' portrait-focus-top' : '') ?>" src="<?= APP_BASE ?><?= View::escape($faction['image_path']) ?>" alt="<?= View::escape($faction['name']) ?>">
                <?php else: ?>
                    <div class="portrait-placeholder" aria-label="<?= View::escape($faction['name']) ?>">◈</div>
                <?php endif ?>
                <div><small><?= View::escape($faction['category']) ?></small><h3><?= View::escape($faction['name']) ?></h3><p><?= View::escape(mb_strimwidth($faction['description'], 0, 120, '…')) ?></p></div>
            </a>
        <?php endforeach ?>
    </div>
</section>

<section class="section campaign-preview">
    <div class="section-heading">
        <div><p class="eyebrow">Comunicados da campanha</p><h2>Atividade recente</h2></div>
    </div>
    <?php if ($campaigns === []): ?>
        <article class="notice"><strong>Sem comunicados registrados.</strong><p>Nenhuma campanha ativa foi encontrada no arquivo.</p></article>
    <?php else: ?>
        <?php foreach ($campaigns as $campaign): ?>
            <article class="notice">
                <div><small><?= View::escape($campaign['status']) ?> • Mestre: <?= View::escape($campaign['gm_name']) ?></small><h3><?= View::escape($campaign['name']) ?></h3></div>
                <p><?= View::escape(mb_strimwidth($campaign['description'] ?? '', 0, 180, '…')) ?></p>
            </article>
        <?php endforeach ?>
    <?php endif ?>
</section>
