<section class="section faction-detail">
    <a class="text-link" href="<?= APP_BASE ?>/factions">← Voltar ao arquivo</a>
    <div class="detail-grid">
        <?php if (!empty($faction['image_path'])): ?>
            <?php
                $detailImagePosition = $faction['name'] === 'Adeptus Custodes'
                    ? ' portrait-custodes'
                    : (in_array($faction['name'], ['Astra Militarum', 'Thousand Sons'], true)
                    ? ' portrait-focus-top'
                    : ($faction['name'] === 'Adeptus Mechanicus'
                        ? ' portrait-mechanicus-detail'
                        : ($faction['name'] === 'Inquisição'
                            ? ' portrait-inquisition-detail'
                            : '')));
            ?>
            <img class="portrait-placeholder portrait-large portrait-image<?= $detailImagePosition ?>" src="<?= APP_BASE ?><?= View::escape($faction['image_path']) ?>" alt="<?= View::escape($faction['name']) ?>">
        <?php else: ?>
            <div class="portrait-placeholder portrait-large" aria-label="<?= View::escape($faction['name']) ?>">◈</div>
        <?php endif ?>
        <div>
            <p class="eyebrow"><?= View::escape($faction['category']) ?> • <?= View::escape($faction['status']) ?></p>
            <h1><?= View::escape($faction['name']) ?></h1>
            <p class="lead"><?= View::escape($faction['description']) ?></p>
        </div>
    </div>
    <div class="detail-sections">
        <?php foreach (['history' => 'História e origem', 'ideology' => 'Ideologia', 'abilities' => 'Habilidades', 'specialties' => 'Especialidades', 'equipment' => 'Equipamentos característicos', 'strengths' => 'Pontos fortes', 'limitations' => 'Limitações'] as $field => $label): ?>
            <?php if (!empty($faction[$field])): ?>
                <article><h2><?= $label ?></h2><p><?= nl2br(View::escape($faction[$field])) ?></p></article>
            <?php endif ?>
        <?php endforeach ?>
    </div>
</section>
