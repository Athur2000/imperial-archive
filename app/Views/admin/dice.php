<header class="command-header"><div><p class="eyebrow">Mesa IA-<?= str_pad((string) $selectedCampaign['id'],4,'0',STR_PAD_LEFT) ?></p><h1>Terminal de rolagens</h1><p class="command-intro">Resultados calculados no servidor com gerador criptograficamente seguro. O histórico é somente leitura.</p></div></header>

<section class="command-panel">
    <form id="roll-form" class="dice-form">
        <input type="hidden" name="_csrf" value="<?= View::escape(Csrf::token()) ?>">
        <input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
        <label>Expressão<input id="dice-expression" name="expression" value="1d20" required maxlength="40" placeholder="2d6+3, 2d20 adv"></label>
        <label>Visibilidade<select name="visibility"><option value="public">Pública</option><option value="private">Privada para quem rolou</option><option value="gm">Apenas mestre</option></select></label>
        <button class="button button-gold" type="submit">Rolar dados</button>
    </form>
    <div id="roll-result" class="roll-result" aria-live="polite"></div>
    <div class="dice-shortcuts" aria-label="Dados rápidos"><?php foreach ([4,6,8,10,12,20,100] as $sides): ?><button type="button" data-die="<?= $sides ?>">D<?= $sides ?></button><?php endforeach ?></div>
</section>

<section class="command-panel module-section" data-campaign-sync data-campaign-id="<?= (int) $selectedCampaign['id'] ?>">
    <div class="command-panel-heading">
        <div><p class="eyebrow">Log da mesa</p><h2>Histórico de rolagens</h2></div>
        <form method="post" action="<?= APP_BASE ?>/roll/clear" onsubmit="return confirm('Zerar todo o histórico de rolagens desta mesa?')">
            <?= Csrf::field() ?>
            <input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
            <input type="hidden" name="return_to" value="admin-dice">
            <button class="button button-danger" type="submit">Zerar histórico</button>
        </form>
    </div>
    <?php if ($history === []): ?><p class="command-empty">Ainda não há rolagens registradas para esta campanha.</p><?php else: ?>
        <div class="command-rolls">
            <?php foreach ($history as $roll): ?><article><div><strong><?= View::escape($roll['user_name']) ?></strong><small><?= View::escape(date('d/m/Y H:i', strtotime($roll['rolled_at']))) ?></small></div><code><?= View::escape($roll['expression']) ?></code><strong class="command-roll-total"><?= (int) $roll['total'] ?></strong><span class="roll-visibility"><?= View::escape($roll['visibility']) ?> • resultado imutável</span></article><?php endforeach ?>
        </div>
    <?php endif ?>
</section>
