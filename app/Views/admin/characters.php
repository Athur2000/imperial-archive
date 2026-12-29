<header class="command-header">
    <div><p class="eyebrow">Mesa IA-<?= str_pad((string) $selectedCampaign['id'], 4, '0', STR_PAD_LEFT) ?></p><h1>Personagens</h1><p class="command-intro">Gerencie fichas, estados e aprovações desta campanha.</p></div>
</header>

<section class="command-panel">
    <div class="command-panel-heading"><div><p class="eyebrow">Fila de aprovação</p><h2>Filtros da ficha</h2></div></div>
    <form method="get" class="module-filter">
        <input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
        <label>Pesquisar<input name="search" value="<?= View::escape($filters['search']) ?>" placeholder="Personagem ou jogador"></label>
        <label>Condição<select name="status"><option value="">Todas</option><?php foreach (['active'=>'Ativo','injured'=>'Ferido','missing'=>'Desaparecido','dead'=>'Morto'] as $value=>$label): ?><option value="<?= $value ?>" <?= $filters['status']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select></label>
        <label>Aprovação<select name="approval"><option value="">Todos</option><?php foreach (['pending'=>'Pendente','approved'=>'Aprovada','rejected'=>'Reprovada'] as $value=>$label): ?><option value="<?= $value ?>" <?= $filters['approval']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select></label>
        <button class="button button-outline" type="submit">Filtrar</button>
    </form>
</section>

<section class="module-card-grid" data-campaign-sync data-campaign-id="<?= (int) $selectedCampaign['id'] ?>">
    <?php foreach ($characters as $character): ?>
        <article class="command-panel entity-card">
            <div class="entity-heading">
                <?php $portraitUrl = PortraitUploadService::resolveUrl($character['portrait'] ?? null); ?>
                <?php if ($portraitUrl !== null): ?><img src="<?= View::escape($portraitUrl) ?>" alt="Retrato de <?= View::escape($character['name']) ?>"><?php else: ?><span class="entity-avatar">☠</span><?php endif ?>
                <div><small><?= View::escape($character['player_name']) ?></small><h2><?= View::escape($character['name']) ?></h2><p><?= View::escape($character['faction_name'] ?? 'Sem facção') ?> • <?= View::escape($character['role_name'] ?? 'Função não definida') ?></p></div>
            </div>
            <div class="entity-tags"><span><?= View::escape($character['status']) ?></span><span class="approval-<?= View::escape($character['approval_status']) ?>"><?= View::escape($character['approval_status']) ?></span></div>
            <div class="character-vitals"><span>Vida <b><?= ($character['life_current'] ?? null) === null ? '—' : (int) $character['life_current'] ?>/<?= ($character['life_max'] ?? null) === null ? '—' : (int) $character['life_max'] ?></b></span><span>Vigor <b><?= ($character['vigor_current'] ?? null) === null ? '—' : (int) $character['vigor_current'] ?>/<?= ($character['vigor_max'] ?? null) === null ? '—' : (int) $character['vigor_max'] ?></b></span><span>Ferimentos <b><?= (int) $character['wound_points'] ?></b></span><span>Corrupção <b><?= (int) $character['corruption_points'] ?></b></span><span>XP <b><?= (int) $character['experience_points'] ?></b></span></div>
            <div class="character-vitals"><span>Sanidade <b><?= (int) ($character['sanity_current'] ?? 100) ?>/<?= (int) ($character['sanity_max'] ?? 100) ?></b></span><span>Fé <b><?= (int) ($character['faith'] ?? 0) ?></b></span><span>Fúria <b><?= (int) ($character['fury_current'] ?? 0) ?>/<?= (int) ($character['fury_max'] ?? 100) ?></b></span></div>
            <form method="post" action="<?= APP_BASE ?>/admin/characters/approval" class="inline-action">
                <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="character_id" value="<?= (int) $character['id'] ?>">
                <select name="approval_status" aria-label="Status de aprovação">
                    <?php foreach (['pending'=>'Pendente','approved'=>'Aprovar ficha','rejected'=>'Reprovar ficha'] as $value=>$label): ?><option value="<?= $value ?>" <?= $character['approval_status']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach ?>
                </select>
                <button class="button button-outline" type="submit">Salvar aprovação</button>
            </form>
            <details class="entity-edit">
                <summary>Editar ficha</summary>
                <form method="post" action="<?= APP_BASE ?>/admin/characters/update" class="module-form" data-faction-role-form enctype="multipart/form-data">
                    <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="character_id" value="<?= (int) $character['id'] ?>">
                    <label class="wide">Foto da ficha<input type="file" name="portrait" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG ou WEBP; até 5 MB.</small></label>
                    <label>Jogador<select name="user_id" required><?php foreach ($players as $player): ?><option value="<?= (int) $player['id'] ?>" <?= (int) $character['user_id']===(int) $player['id']?'selected':'' ?>><?= View::escape($player['name']) ?></option><?php endforeach ?></select></label>
                    <label>Facção<select name="faction_id" required data-faction-select><option value="">Selecione a facção</option><?php foreach ($factions as $faction): ?><option value="<?= (int) $faction['id'] ?>" data-roles="<?= View::escape(json_encode($faction['roles'], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>" <?= (int) $character['faction_id']===(int) $faction['id']?'selected':'' ?>><?= View::escape($faction['name']) ?></option><?php endforeach ?></select></label>
                    <label>Nome<input name="name" required maxlength="120" value="<?= View::escape($character['name']) ?>"></label>
                    <label>Classe/função<select name="role_name" required data-role-select data-current-role="<?= View::escape($character['role_name']) ?>">
                        <option value="">Escolha a facção primeiro</option>
                        <?php foreach (FactionRoleCatalog::forFaction($character['faction_name'] ?? '') as $role): ?>
                            <option value="<?= View::escape($role) ?>" <?= $character['role_name'] === $role ? 'selected' : '' ?>><?= View::escape($role) ?></option>
                        <?php endforeach ?>
                    </select><small>As opções dependem da facção.</small></label>
                    <label>Patente<input name="rank_name" maxlength="150" value="<?= View::escape($character['rank_name']) ?>"></label>
                    <label>Origem<input name="origin" maxlength="150" value="<?= View::escape($character['origin']) ?>"></label>
                    <label>Idade<input name="age" maxlength="30" value="<?= View::escape($character['age']) ?>"></label>
                    <label>Condição<select name="status"><?php foreach (['active','injured','missing','dead'] as $status): ?><option value="<?= $status ?>" <?= $character['status']===$status?'selected':'' ?>><?= View::escape($status) ?></option><?php endforeach ?></select></label>
                    <label>Ferimentos<input type="number" min="0" max="1000000" name="wound_points" value="<?= (int) $character['wound_points'] ?>"></label>
                    <label>Corrupção<input type="number" min="0" max="1000000" name="corruption_points" value="<?= (int) $character['corruption_points'] ?>"></label>
                    <label>Experiência<input type="number" min="0" max="1000000" name="experience_points" value="<?= (int) $character['experience_points'] ?>"></label>
                    <label>Vida atual<input type="number" name="life_current" min="0" max="11000" value="<?= View::escape($character['life_current'] ?? '') ?>"></label>
                    <label>Vida máxima<input type="number" name="life_max" min="1" max="11000" value="<?= View::escape($character['life_max'] ?? '') ?>"></label>
                    <label>Vigor atual<input type="number" name="vigor_current" min="0" max="11000" value="<?= View::escape($character['vigor_current'] ?? '') ?>"></label>
                    <label>Vigor máximo<input type="number" name="vigor_max" min="1" max="11000" value="<?= View::escape($character['vigor_max'] ?? '') ?>"></label>
                    <fieldset class="wide status-fieldset"><legend>Atributos principais</legend>
                        <?php foreach (['strength'=>'Força','defense'=>'Defesa','accuracy'=>'Precisão','intelligence'=>'Inteligência','perception'=>'Percepção','determination'=>'Determinação'] as $field=>$label): ?>
                            <label><?= $label ?><input type="number" name="<?= $field ?>" min="0" max="1000000" value="<?= (int) ($character[$field] ?? 0) ?>"></label>
                        <?php endforeach ?>
                    </fieldset>
                    <fieldset class="wide status-fieldset"><legend>Status secundários</legend>
                        <?php foreach (['initiative'=>'Iniciativa','mobility'=>'Mobilidade','resistance'=>'Resistência','luck'=>'Sorte','stealth'=>'Furtividade'] as $field=>$label): ?>
                            <label><?= $label ?><input type="number" name="<?= $field ?>" min="0" max="1000000" value="<?= (int) ($character[$field] ?? 0) ?>"></label>
                        <?php endforeach ?>
                    </fieldset>
                    <fieldset class="wide status-fieldset"><legend>Status especiais</legend>
                        <label>Sanidade atual<input type="number" name="sanity_current" min="0" max="1000000" value="<?= (int) ($character['sanity_current'] ?? 100) ?>"></label>
                        <label>Sanidade máxima<input type="number" name="sanity_max" min="0" max="1000000" value="<?= (int) ($character['sanity_max'] ?? 100) ?>"></label>
                        <label>Fé<input type="number" name="faith" min="0" max="1000000" value="<?= (int) ($character['faith'] ?? 0) ?>"></label>
                        <label>Fúria atual<input type="number" name="fury_current" min="0" max="1000000" value="<?= (int) ($character['fury_current'] ?? 0) ?>"></label>
                        <label>Fúria máxima<input type="number" name="fury_max" min="0" max="1000000" value="<?= (int) ($character['fury_max'] ?? 100) ?>"></label>
                    </fieldset>
                    <label class="wide">História<textarea name="backstory" maxlength="10000"><?= View::escape($character['backstory']) ?></textarea></label>
                    <label>Personalidade<textarea name="personality" maxlength="10000"><?= View::escape($character['personality']) ?></textarea></label>
                    <label>Objetivos<textarea name="objectives" maxlength="10000"><?= View::escape($character['objectives']) ?></textarea></label>
                    <button class="button button-gold" type="submit">Salvar ficha</button>
                </form>
                <section class="status-section">
                    <h3>Ferimentos críticos</h3>
                    <form method="post" action="<?= APP_BASE ?>/admin/characters/wounds/add" class="module-form module-form-inline">
                        <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="character_id" value="<?= (int) $character['id'] ?>">
                        <label>Descrição<input name="description" maxlength="255" required></label>
                        <label>Gravidade<select name="severity"><?php foreach (['leve'=>'Leve','moderada'=>'Moderada','grave'=>'Grave','critica'=>'Crítica'] as $value=>$label): ?><option value="<?= $value ?>"><?= $label ?></option><?php endforeach ?></select></label>
                        <label>Efeitos<input name="effects" maxlength="2000"></label>
                        <button class="button button-outline" type="submit">Adicionar</button>
                    </form>
                    <?php foreach (($character['_wounds'] ?? []) as $wound): ?>
                        <form method="post" action="<?= APP_BASE ?>/admin/characters/wounds/update" class="module-form module-form-inline">
                            <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="character_id" value="<?= (int) $character['id'] ?>"><input type="hidden" name="wound_id" value="<?= (int) $wound['id'] ?>">
                            <label>Descrição<input name="description" maxlength="255" required value="<?= View::escape($wound['description']) ?>"></label>
                            <label>Gravidade<select name="severity"><?php foreach (['leve'=>'Leve','moderada'=>'Moderada','grave'=>'Grave','critica'=>'Crítica'] as $value=>$label): ?><option value="<?= $value ?>" <?= $wound['severity']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach ?></select></label>
                            <label>Efeitos<input name="effects" maxlength="2000" value="<?= View::escape($wound['effects']) ?>"></label>
                            <button class="button button-outline" type="submit">Salvar ferimento</button>
                        </form>
                        <form method="post" action="<?= APP_BASE ?>/admin/characters/wounds/remove" class="inline-action">
                            <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>"><input type="hidden" name="character_id" value="<?= (int) $character['id'] ?>"><input type="hidden" name="wound_id" value="<?= (int) $wound['id'] ?>">
                            <button class="button button-danger" type="submit">Remover ferimento</button>
                        </form>
                    <?php endforeach ?>
                </section>
                <section class="status-section">
                    <h3>Histórico de alterações</h3>
                    <?php if (($character['_history'] ?? []) !== []): ?>
                        <?php foreach (($character['_history'] ?? []) as $change): ?>
                            <p class="status-history"><b><?= View::escape($change['field_name']) ?></b>: <?= View::escape((string) ($change['old_value'] ?? '—')) ?> → <?= View::escape((string) ($change['new_value'] ?? '—')) ?> <small><?= View::escape($change['changed_by_name']) ?> • <?= View::escape($change['created_at']) ?></small></p>
                        <?php endforeach ?>
                    <?php else: ?>
                        <p class="command-empty">Nenhuma alteração registrada.</p>
                    <?php endif ?>
                </section>
            </details>
        </article>
    <?php endforeach ?>
    <?php if ($characters === []): ?><p class="command-empty">Nenhuma ficha corresponde aos filtros.</p><?php endif ?>
</section>

