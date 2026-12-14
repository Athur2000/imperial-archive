<header class="command-header"><div><p class="eyebrow">Mesa IA-<?= str_pad((string) $selectedCampaign['id'],4,'0',STR_PAD_LEFT) ?></p><h1>Inventário e equipamentos</h1><p class="command-intro">Catálogo comum, distribuição por personagem e trilha de alterações.</p></div></header>

<section class="command-panel">
    <div class="command-panel-heading"><div><p class="eyebrow">Distribuição</p><h2>Conceder equipamento</h2></div></div>
    <?php if ($characters === [] || $items === []): ?><p class="command-empty">Cadastre pelo menos um personagem e um item para distribuir equipamentos.</p><?php else: ?>
        <form method="post" action="<?= APP_BASE ?>/admin/inventory/grant" class="module-form module-form-inline">
            <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
            <label>Personagem<select name="character_id" required><?php foreach ($characters as $character): ?><option value="<?= (int) $character['id'] ?>"><?= View::escape($character['name']) ?></option><?php endforeach ?></select></label>
            <label>Item<select name="item_id" required><?php foreach ($items as $item): ?><option value="<?= (int) $item['id'] ?>"><?= View::escape($item['name']) ?> — <?= View::escape($item['category']) ?></option><?php endforeach ?></select></label>
            <label>Quantidade<input type="number" name="quantity" min="1" max="10000" value="1" required></label>
            <button class="button button-gold" type="submit">Distribuir</button>
        </form>
    <?php endif ?>
</section>

<section class="command-panel module-section">
    <div class="command-panel-heading"><div><p class="eyebrow">Inventário por ficha</p><h2>Itens distribuídos</h2></div></div>
    <?php if ($inventory === []): ?><p class="command-empty">Nenhum item distribuído nesta mesa.</p><?php else: ?>
        <div class="table-wrap"><table class="command-table"><thead><tr><th>Personagem</th><th>Equipamento</th><th>Categoria</th><th>Quantidade</th><th>Equipado</th><th>Ações</th></tr></thead><tbody>
        <?php foreach ($inventory as $entry): $updateFormId = 'inventory-update-' . (int) $entry['character_id'] . '-' . (int) $entry['item_id']; ?><tr>
            <td><form id="<?= View::escape($updateFormId) ?>" method="post" action="<?= APP_BASE ?>/admin/inventory/update"></form><input form="<?= View::escape($updateFormId) ?>" type="hidden" name="_csrf" value="<?= View::escape(Csrf::token()) ?>"><input form="<?= View::escape($updateFormId) ?>" type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input form="<?= View::escape($updateFormId) ?>" type="hidden" name="character_id" value="<?= (int) $entry['character_id'] ?>"><?= View::escape($entry['character_name']) ?></td>
            <td><input form="<?= View::escape($updateFormId) ?>" type="hidden" name="item_id" value="<?= (int) $entry['item_id'] ?>"><?= View::escape($entry['item_name']) ?></td><td><?= View::escape($entry['category']) ?></td>
            <td><input form="<?= View::escape($updateFormId) ?>" class="quantity-input" type="number" name="quantity" min="1" max="10000" value="<?= (int) $entry['quantity'] ?>"></td>
            <td><select form="<?= View::escape($updateFormId) ?>" name="equipped"><option value="0" <?= !$entry['equipped']?'selected':'' ?>>Não</option><option value="1" <?= $entry['equipped']?'selected':'' ?>>Sim</option></select></td><td><button form="<?= View::escape($updateFormId) ?>" class="button button-outline" type="submit">Salvar</button>
                <form method="post" action="<?= APP_BASE ?>/admin/inventory/remove" class="inline-form"><?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="character_id" value="<?= (int) $entry['character_id'] ?>"><input type="hidden" name="item_id" value="<?= (int) $entry['item_id'] ?>"><button class="button button-danger" type="submit">Remover</button></form>
            </td></tr><?php endforeach ?>
        </tbody></table></div>
    <?php endif ?>
</section>

<section class="module-columns">
    <details class="create-campaign" open><summary>Cadastrar item no catálogo</summary>
        <form method="post" action="<?= APP_BASE ?>/admin/inventory/items" class="module-form">
            <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
            <label>Nome<input name="name" required maxlength="150"></label><label>Categoria<input name="category" required maxlength="50" placeholder="Arma, armadura, relíquia..."></label>
            <label>Peso<input type="number" name="weight" min="0" step="0.01"></label><label>Descrição<textarea name="description" maxlength="10000"></textarea></label>
            <label>Efeitos<textarea name="effects" maxlength="10000"></textarea></label><label>Modificadores<textarea name="modifiers" maxlength="10000"></textarea></label>
            <label>Requisitos<textarea name="requirements" maxlength="10000"></textarea></label><button class="button button-gold" type="submit">Cadastrar item</button>
        </form>
    </details>
    <section class="command-panel"><div class="command-panel-heading"><div><p class="eyebrow">Auditoria</p><h2>Distribuições recentes</h2></div></div>
        <?php foreach ($history as $event): ?><article class="activity-row"><strong><?= View::escape($event['item_name']) ?> → <?= View::escape($event['character_name']) ?></strong><span><?= View::escape($event['action']) ?>: <?= (int) $event['quantity'] ?> • <?= View::escape($event['user_name']) ?></span><time><?= View::escape($event['created_at']) ?></time></article><?php endforeach ?>
        <?php if ($history === []): ?><p class="command-empty">Sem alterações registradas.</p><?php endif ?>
    </section>
</section>

<section class="command-panel module-section">
    <div class="command-panel-heading"><div><p class="eyebrow">Catálogo compartilhado</p><h2>Itens cadastrados</h2></div></div>
    <?php foreach ($items as $item): ?><article class="activity-row"><strong><?= View::escape($item['name']) ?></strong><span><?= View::escape($item['category']) ?><?= $item['weight'] !== null ? ' • ' . View::escape($item['weight']) . ' kg' : '' ?></span><small><?= View::escape($item['description']) ?></small></article><?php endforeach ?>
</section>
