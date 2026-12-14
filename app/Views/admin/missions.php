<header class="command-header"><div><p class="eyebrow">Mesa IA-<?= str_pad((string) $selectedCampaign['id'],4,'0',STR_PAD_LEFT) ?></p><h1>Missões e operações</h1><p class="command-intro">Planeje objetivos, controle o estado e proteja operações confidenciais.</p></div></header>

<section class="module-card-grid">
    <?php foreach ($missions as $mission): ?>
        <article class="command-panel entity-card">
            <div class="entity-heading"><span class="entity-avatar">⌖</span><div><small><?= View::escape($mission['code'] ?: 'OPERAÇÃO SEM CÓDIGO') ?> • <?= View::escape($mission['visibility']) ?></small><h2><?= View::escape($mission['name']) ?></h2><p><?= View::escape($mission['location'] ?: 'Local não definido') ?> • Ameaça <?= View::escape($mission['threat_level'] ?: '—') ?></p></div></div>
            <p class="entity-description"><?= nl2br(View::escape($mission['objective'] ?: $mission['description'])) ?></p>
            <div class="entity-tags"><span><?= View::escape($mission['status']) ?></span><span><?= View::escape($mission['enemy_faction_name'] ?? 'Sem facção inimiga') ?></span></div>
            <?php if (!empty($mission['character_ids']) || !empty($mission['npc_ids'])): ?><p class="entity-description">
                <?php if (!empty($mission['character_names'])): ?>Personagens: <?= View::escape($mission['character_names']) ?><?php endif ?>
                <?php if (!empty($mission['npc_names'])): ?> • NPCs: <?= View::escape($mission['npc_names']) ?><?php endif ?>
            </p><?php endif ?>
            <details class="entity-edit"><summary>Editar e registrar resultado</summary>
                <form method="post" action="<?= APP_BASE ?>/admin/missions/update" class="module-form">
                    <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="mission_id" value="<?= (int) $mission['id'] ?>">
                    <label>Nome<input name="name" required maxlength="150" value="<?= View::escape($mission['name']) ?>"></label>
                    <label>Código<input name="code" maxlength="50" value="<?= View::escape($mission['code']) ?>"></label>
                    <label>Descrição<textarea name="description" maxlength="10000"><?= View::escape($mission['description']) ?></textarea></label>
                    <label>Objetivo principal<textarea name="objective" maxlength="10000"><?= View::escape($mission['objective']) ?></textarea></label>
                    <label>Objetivos secundários<textarea name="secondary_objectives" maxlength="10000"><?= View::escape($mission['secondary_objectives']) ?></textarea></label>
                    <label>Localização<input name="location" maxlength="200" value="<?= View::escape($mission['location']) ?>"></label>
                    <label>Nível de ameaça<input name="threat_level" maxlength="40" value="<?= View::escape($mission['threat_level']) ?>"></label>
                    <label>Facção inimiga<select name="enemy_faction_id"><option value="">Não definida</option><?php foreach ($factions as $faction): ?><option value="<?= (int) $faction['id'] ?>" <?= (int) $mission['enemy_faction_id']===(int) $faction['id']?'selected':'' ?>><?= View::escape($faction['name']) ?></option><?php endforeach ?></select></label>
                    <?php $selectedNpcIds = array_map('intval', explode(',', (string) ($mission['npc_ids'] ?? ''))); $selectedCharacterIds = array_map('intval', explode(',', (string) ($mission['character_ids'] ?? ''))); ?>
                    <label>NPCs relacionados<select name="npc_ids[]" multiple size="4"><?php foreach ($npcs as $npc): ?><option value="<?= (int) $npc['id'] ?>" <?= in_array((int) $npc['id'], $selectedNpcIds, true)?'selected':'' ?>><?= View::escape($npc['name']) ?></option><?php endforeach ?></select></label>
                    <label>Personagens participantes<select name="character_ids[]" multiple size="4"><?php foreach ($characters as $character): ?><option value="<?= (int) $character['id'] ?>" <?= in_array((int) $character['id'], $selectedCharacterIds, true)?'selected':'' ?>><?= View::escape($character['name']) ?> — <?= View::escape($character['player_name']) ?></option><?php endforeach ?></select></label>
                    <label>Status<select name="status"><?php foreach (['pending','active','completed','failed','archived'] as $status): ?><option value="<?= $status ?>" <?= $mission['status']===$status?'selected':'' ?>><?= View::escape($status) ?></option><?php endforeach ?></select></label>
                    <label>Visibilidade<select name="visibility"><?php foreach (['public','participants','gm'] as $visibility): ?><option value="<?= $visibility ?>" <?= $mission['visibility']===$visibility?'selected':'' ?>><?= View::escape($visibility) ?></option><?php endforeach ?></select></label>
                    <label>Recompensas<textarea name="rewards" maxlength="10000"><?= View::escape($mission['rewards']) ?></textarea></label>
                    <label>Consequências<textarea name="consequences" maxlength="10000"><?= View::escape($mission['consequences']) ?></textarea></label>
                    <label>Resultado<textarea name="result" maxlength="10000"><?= View::escape($mission['result']) ?></textarea></label>
                    <button class="button button-gold" type="submit">Salvar operação</button>
                </form>
            </details>
        </article>
    <?php endforeach ?>
    <?php if ($missions === []): ?><p class="command-empty">Nenhuma operação cadastrada nesta mesa.</p><?php endif ?>
</section>

<details class="create-campaign" open>
    <summary>Criar operação</summary>
    <form method="post" action="<?= APP_BASE ?>/admin/missions/create" class="module-form">
        <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
        <label>Nome<input name="name" required maxlength="150"></label><label>Código<input name="code" maxlength="50"></label>
        <label>Descrição<textarea name="description" maxlength="10000"></textarea></label><label>Objetivo principal<textarea name="objective" maxlength="10000"></textarea></label>
        <label>Objetivos secundários<textarea name="secondary_objectives" maxlength="10000"></textarea></label><label>Localização<input name="location" maxlength="200"></label>
        <label>Nível de ameaça<input name="threat_level" maxlength="40"></label>
        <label>Facção inimiga<select name="enemy_faction_id"><option value="">Não definida</option><?php foreach ($factions as $faction): ?><option value="<?= (int) $faction['id'] ?>"><?= View::escape($faction['name']) ?></option><?php endforeach ?></select></label>
        <label>NPCs relacionados<select name="npc_ids[]" multiple size="4"><?php foreach ($npcs as $npc): ?><option value="<?= (int) $npc['id'] ?>"><?= View::escape($npc['name']) ?></option><?php endforeach ?></select></label>
        <label>Personagens participantes<select name="character_ids[]" multiple size="4"><?php foreach ($characters as $character): ?><option value="<?= (int) $character['id'] ?>"><?= View::escape($character['name']) ?> — <?= View::escape($character['player_name']) ?></option><?php endforeach ?></select></label>
        <label>Status<select name="status"><option value="pending">Pendente</option><option value="active">Em andamento</option></select></label>
        <label>Visibilidade<select name="visibility"><option value="participants">Participantes</option><option value="public">Pública</option><option value="gm">Exclusiva do mestre</option></select></label>
        <label>Recompensas<textarea name="rewards" maxlength="10000"></textarea></label><label>Consequências<textarea name="consequences" maxlength="10000"></textarea></label>
        <button class="button button-gold" type="submit">Registrar operação</button>
    </form>
</details>
