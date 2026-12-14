<header class="command-header"><div><p class="eyebrow">Mesa IA-<?= str_pad((string) $selectedCampaign['id'],4,'0',STR_PAD_LEFT) ?></p><h1>NPCs e inimigos</h1><p class="command-intro">Cadastre aliados, contatos, comandantes e ameaças ligados à campanha.</p></div></header>

<section class="module-card-grid">
    <?php foreach ($npcs as $npc): ?>
        <article class="command-panel entity-card">
            <div class="entity-heading"><span class="entity-avatar">☠</span><div><small><?= View::escape($npc['npc_type'] ?: 'NPC') ?> • <?= View::escape($npc['visibility']) ?></small><h2><?= View::escape($npc['name']) ?></h2><p><?= View::escape($npc['faction_name'] ?? 'Sem facção') ?> • <?= View::escape($npc['status']) ?></p></div></div>
            <p class="entity-description"><?= nl2br(View::escape($npc['description'])) ?></p>
            <form method="post" action="<?= APP_BASE ?>/admin/npcs/status" class="inline-action">
                <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="npc_id" value="<?= (int) $npc['id'] ?>">
                <select name="status"><?php foreach (['active','inactive','missing','dead'] as $status): ?><option value="<?= $status ?>" <?= $npc['status']===$status?'selected':'' ?>><?= View::escape($status) ?></option><?php endforeach ?></select><button class="button button-outline" type="submit">Atualizar estado</button>
            </form>
            <details class="entity-edit"><summary>Editar registro</summary>
                <form method="post" action="<?= APP_BASE ?>/admin/npcs/update" class="module-form">
                    <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="npc_id" value="<?= (int) $npc['id'] ?>">
                    <label>Nome<input name="name" required maxlength="120" value="<?= View::escape($npc['name']) ?>"></label><label>Tipo<input name="npc_type" maxlength="50" value="<?= View::escape($npc['npc_type']) ?>"></label>
                    <label>Facção<select name="faction_id"><option value="">Não definida</option><?php foreach ($factions as $faction): ?><option value="<?= (int) $faction['id'] ?>" <?= (int) $npc['faction_id']===(int) $faction['id']?'selected':'' ?>><?= View::escape($faction['name']) ?></option><?php endforeach ?></select></label>
                    <label>Visibilidade<select name="visibility"><?php foreach (['public','participants','gm'] as $visibility): ?><option value="<?= $visibility ?>" <?= $npc['visibility']===$visibility?'selected':'' ?>><?= View::escape($visibility) ?></option><?php endforeach ?></select></label>
                    <label>Descrição<textarea name="description" maxlength="10000"><?= View::escape($npc['description']) ?></textarea></label><label>História<textarea name="history" maxlength="10000"><?= View::escape($npc['history']) ?></textarea></label>
                    <label>Personalidade<textarea name="personality" maxlength="10000"><?= View::escape($npc['personality']) ?></textarea></label><label>Objetivos<textarea name="objectives" maxlength="10000"><?= View::escape($npc['objectives']) ?></textarea></label>
                    <label>Habilidades<textarea name="skills" maxlength="10000"><?= View::escape($npc['skills']) ?></textarea></label><label>Equipamentos<textarea name="equipment" maxlength="10000"><?= View::escape($npc['equipment']) ?></textarea></label>
                    <button class="button button-gold" type="submit">Salvar NPC</button>
                </form>
            </details>
        </article>
    <?php endforeach ?>
    <?php if ($npcs === []): ?><p class="command-empty">Nenhum NPC registrado nesta mesa.</p><?php endif ?>
</section>

<details class="create-campaign" open>
    <summary>Cadastrar NPC</summary>
    <form method="post" action="<?= APP_BASE ?>/admin/npcs/create" class="module-form">
        <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
        <label>Nome<input name="name" required maxlength="120"></label><label>Tipo<input name="npc_type" maxlength="50" placeholder="Aliado, inimigo, contato..."></label>
        <label>Facção<select name="faction_id"><option value="">Não definida</option><?php foreach ($factions as $faction): ?><option value="<?= (int) $faction['id'] ?>"><?= View::escape($faction['name']) ?></option><?php endforeach ?></select></label>
        <label>Visibilidade<select name="visibility"><option value="participants">Participantes</option><option value="public">Pública</option><option value="gm">Exclusiva do mestre</option></select></label>
        <label>Descrição<textarea name="description" maxlength="10000"></textarea></label><label>História<textarea name="history" maxlength="10000"></textarea></label>
        <label>Personalidade<textarea name="personality" maxlength="10000"></textarea></label><label>Objetivos<textarea name="objectives" maxlength="10000"></textarea></label>
        <label>Habilidades<textarea name="skills" maxlength="10000"></textarea></label><label>Equipamentos<textarea name="equipment" maxlength="10000"></textarea></label>
        <button class="button button-gold" type="submit">Registrar NPC</button>
    </form>
</details>
