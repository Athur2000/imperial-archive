<section class="section page-header">
    <p class="eyebrow">Enciclopédia do Imperium</p>
    <h1>Facções do Milênio 41</h1>
</section>

<section class="section">
    <div class="filter-bar" aria-label="Filtrar facções">
        <a class="<?= $category === null ? 'active' : '' ?>" href="<?= APP_BASE ?>/factions">Todas</a>
        <a class="<?= $category === 'Imperium da Humanidade' ? 'active' : '' ?>" href="<?= APP_BASE ?>/factions?category=Imperium%20da%20Humanidade">Imperium</a>
        <a class="<?= $category === 'Forças do Caos' ? 'active' : '' ?>" href="<?= APP_BASE ?>/factions?category=Forças%20do%20Caos">Thousand Sons</a>
    </div>
    <div class="faction-grid">
        <?php foreach ($factions as $faction): ?>
            <a class="faction-card" href="<?= APP_BASE ?>/faction?id=<?= (int) $faction['id'] ?>">
                <?php if (!empty($faction['image_path'])): ?>
                    <img class="portrait-placeholder portrait-image<?= $faction['name'] === 'Adeptus Custodes' ? ' portrait-custodes' : (in_array($faction['name'], ['Astra Militarum', 'Thousand Sons'], true) ? ' portrait-focus-top' : ($faction['name'] === 'Inquisição' ? ' portrait-inquisition-detail' : '')) ?>" src="<?= APP_BASE ?><?= View::escape($faction['image_path']) ?>" alt="<?= View::escape($faction['name']) ?>">
                <?php else: ?>
                    <div class="portrait-placeholder" aria-label="<?= View::escape($faction['name']) ?>">◈</div>
                <?php endif ?>
                <div>
                    <small><?= View::escape($faction['category']) ?> • <?= View::escape($faction['status']) ?></small>
                    <h3><?= View::escape($faction['name']) ?></h3>
                    <p><?= View::escape(mb_strimwidth($faction['description'], 0, 140, '…')) ?></p>
                </div>
            </a>
        <?php endforeach ?>
        <?php if ($factions === []): ?><div class="empty-state">Nenhuma facção encontrada neste registro.</div><?php endif ?>
    </div>
</section>
