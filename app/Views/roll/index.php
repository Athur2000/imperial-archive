<section class="section narrow" <?= !empty($campaignId) ? 'data-campaign-roll-sync data-campaign-id="' . (int) $campaignId . '"' : '' ?>>
    <p class="eyebrow">Terminal mecanicus</p>
    <h1>Rolagem de dados</h1>
    <form id="roll-form" class="dice-form">
        <input type="hidden" name="_csrf" value="<?= View::escape(Csrf::token()) ?>">
        <?php if (!empty($campaignId)): ?><input type="hidden" name="campaign_id" value="<?= (int) $campaignId ?>"><?php endif ?>
        <label>Expressão<input id="dice-expression" name="expression" value="1d20" required maxlength="40" placeholder="Ex.: 2d6+3 adv"></label>
        <label>Visibilidade<select name="visibility"><option value="public">Pública</option><option value="private">Privada</option><?php if (Auth::hasRole('admin','mestre')): ?><option value="gm">Apenas mestre</option><?php endif ?></select></label>
        <button class="button button-gold" type="submit">Rolar</button>
    </form>
    <div id="roll-result" class="roll-result" aria-live="polite"></div>
    <div class="dice-shortcuts" aria-label="Dados rápidos">
        <?php foreach ([4,6,8,10,12,20,100] as $sides): ?><button type="button" data-die="<?= $sides ?>">D<?= $sides ?></button><?php endforeach ?>
    </div>
    <div class="roll-history-heading">
        <h2>Histórico</h2>
        <?php if (!empty($campaignId)): ?>
            <?php if (!empty($canClearCampaignHistory)): ?>
                <form method="post" action="<?= APP_BASE ?>/roll/clear" onsubmit="return confirm('Zerar todo o histórico de rolagens desta mesa?')">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="campaign_id" value="<?= (int) $campaignId ?>">
                    <button class="button button-danger" type="submit">Zerar histórico</button>
                </form>
            <?php endif ?>
        <?php else: ?>
            <form method="post" action="<?= APP_BASE ?>/roll/clear" onsubmit="return confirm('Zerar seu histórico de rolagens?')">
                <?= Csrf::field() ?>
                <button class="button button-danger" type="submit">Zerar histórico</button>
            </form>
        <?php endif ?>
    </div>
    <div class="roll-history">
        <?php foreach ($history as $roll): ?>
            <article>
                <div><strong><?= View::escape($roll['user_name']) ?></strong><small><?= View::escape($roll['rolled_at']) ?></small></div>
                <code><?= View::escape($roll['expression']) ?></code>
                <strong class="roll-total"><?= (int) $roll['total'] ?></strong>
            </article>
        <?php endforeach ?>
    </div>
</section>
