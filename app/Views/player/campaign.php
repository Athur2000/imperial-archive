<?php
$secretMessages = $secretMessages ?? [];
$wounds = $wounds ?? [];
?>
<section class="section player-dashboard">
    <p class="eyebrow">Mesa de <?= View::escape($campaign['game_master_name']) ?></p>
    <div class="section-heading">
        <div><h1><?= View::escape($campaign['name']) ?></h1><p class="entity-description"><?= View::escape($campaign['description'] ?: 'Sua campanha no Imperial Archives.') ?></p></div>
        <a class="button button-outline" href="<?= APP_BASE ?>/player">Voltar às campanhas</a>
    </div>

    <?php if ($character === null): ?>
        <section class="command-panel player-character-create">
            <div class="command-panel-heading"><div><p class="eyebrow">Ficha obrigatória</p><h2>Crie seu personagem para esta mesa</h2></div></div>
            <p class="command-empty">Cada jogador pode ter uma ficha nesta campanha. Ela ficará pendente para aprovação do mestre, mas você poderá jogar enquanto aguarda.</p>
            <form method="post" action="<?= APP_BASE ?>/player/campaign/create-character" class="module-form" data-faction-role-form enctype="multipart/form-data">
                <?= Csrf::field() ?>
                <input type="hidden" name="campaign_id" value="<?= (int) $campaign['id'] ?>">
                <label class="wide">Foto do personagem (opcional)<input type="file" name="portrait" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG ou WEBP; até 5 MB.</small></label>
                <label>Nome do personagem<input name="name" required minlength="3" maxlength="120"></label>
                <label>Facção<select name="faction_id" required data-faction-select><option value="">Selecione a facção</option><?php foreach ($factions as $faction): ?><option value="<?= (int) $faction['id'] ?>" data-roles="<?= View::escape(json_encode($faction['roles'], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"><?= View::escape($faction['name']) ?></option><?php endforeach ?></select></label>
                <label>Origem<input name="origin" maxlength="150" placeholder="Planeta, mundo-forja, colônia..."></label>
                <label>Classe ou função<select name="role_name" required data-role-select data-current-role=""><option value="">Escolha a facção primeiro</option></select><small>As opções mudam conforme a facção escolhida.</small></label>
                <label>Patente<input name="rank_name" maxlength="150"></label>
                <label>Idade<input name="age" maxlength="30"></label>
                <label class="wide">História<textarea name="backstory" maxlength="10000" rows="5"></textarea></label>
                <label>Personalidade<textarea name="personality" maxlength="10000"></textarea></label>
                <label>Objetivos<textarea name="objectives" maxlength="10000"></textarea></label>
                <button class="button button-gold" type="submit">Criar ficha e abrir a mesa</button>
            </form>
        </section>
    <?php else: ?>
        <section class="command-panel player-character-sheet">
            <div class="command-panel-heading">
                <?php $portraitUrl = PortraitUploadService::resolveUrl($character['portrait'] ?? null); ?>
                <?php if ($portraitUrl !== null): ?>
                    <img class="player-character-portrait" src="<?= View::escape($portraitUrl) ?>" alt="Foto de <?= View::escape($character['name']) ?>">
                <?php endif ?>
                <div><p class="eyebrow">Sua ficha</p><h2><?= View::escape($character['name']) ?></h2></div>
                <span class="approval-<?= View::escape($character['approval_status']) ?>"><?= $character['approval_status'] === 'approved' ? 'Aprovada' : ($character['approval_status'] === 'rejected' ? 'Reprovada' : 'Pendente de aprovação') ?></span>
            </div>
            <?php if ($character['approval_status'] === 'pending'): ?><p class="command-empty">O mestre ainda está analisando sua ficha. Você pode jogar e rolar dados enquanto isso.</p><?php elseif ($character['approval_status'] === 'rejected'): ?><p class="command-empty">O mestre solicitou ajustes. Entre em contato com ele para revisar sua ficha.</p><?php endif ?>
            <div class="player-sheet-grid">
                <p><small>Facção</small><strong><?= View::escape($character['faction_name'] ?? 'Não definida') ?></strong></p>
                <p><small>Origem</small><strong><?= View::escape($character['origin'] ?: 'Não informada') ?></strong></p>
                <p><small>Classe / função</small><strong><?= View::escape($character['role_name'] ?: 'Não informada') ?></strong></p>
                <p><small>Patente</small><strong><?= View::escape($character['rank_name'] ?: 'Não informada') ?></strong></p>
                <p><small>Idade</small><strong><?= View::escape($character['age'] ?: 'Não informada') ?></strong></p>
                <?php $characterStatus = (string) ($character['status'] ?? 'active'); ?>
                <p><small>Condição</small><strong><?= $characterStatus === 'active' ? 'Ativo' : ($characterStatus === 'injured' ? 'Ferido' : ($characterStatus === 'missing' ? 'Desaparecido' : 'Morto')) ?></strong></p>
            </div>
            <?php foreach (['backstory' => 'História', 'personality' => 'Personalidade', 'objectives' => 'Objetivos'] as $field => $label): ?>
                <?php if ($character[$field] !== ''): ?><section class="player-sheet-text"><h3><?= $label ?></h3><p><?= nl2br(View::escape($character[$field])) ?></p></section><?php endif ?>
            <?php endforeach ?>
            <section class="status-section" data-character-status
                     data-campaign-id="<?= (int) $campaign['id'] ?>"
                     data-updated-at="<?= View::escape((string) ($character['updated_at'] ?? '')) ?>">
                <h3>Status básicos e especiais</h3>
                <div class="status-meter-grid">
                    <?php
                    $meters = [
                        'Vida' => [(int) ($character['life_current'] ?? 0), (int) ($character['life_max'] ?? 0), 'life'],
                        'Vigor' => [(int) ($character['vigor_current'] ?? 0), (int) ($character['vigor_max'] ?? 0), 'vigor'],
                        'Corrupção' => [(int) $character['corruption_points'], 100, 'corruption'],
                        'Sanidade' => [(int) ($character['sanity_current'] ?? 100), (int) ($character['sanity_max'] ?? 100), 'sanity'],
                        'Fúria' => [(int) ($character['fury_current'] ?? 0), (int) ($character['fury_max'] ?? 100), 'fury'],
                    ];
                    foreach ($meters as $label => [$current, $maximum, $type]):
                        $percent = $maximum > 0 ? max(0, min(100, (int) round($current * 100 / $maximum))) : 0;
                    ?>
                        <div class="status-meter status-meter-<?= $type ?>">
                            <span><small><?= $label ?></small><b><?= $current ?><?= $maximum > 0 ? '/' . $maximum : '' ?></b></span>
                            <div><i style="width: <?= $percent ?>%"></i></div>
                        </div>
                    <?php endforeach ?>
                    <div class="status-meter status-meter-faith"><span><small>Fé</small><b><?= (int) ($character['faith'] ?? 0) ?></b></span><div><i style="width: <?= max(0, min(100, (int) ($character['faith'] ?? 0))) ?>%"></i></div></div>
                </div>
            </section>
            <section class="status-section">
                <h3>Atributos principais</h3>
                <div class="attribute-grid">
                    <?php foreach ([
                        'strength' => 'Força', 'defense' => 'Defesa', 'accuracy' => 'Precisão',
                        'intelligence' => 'Inteligência', 'perception' => 'Percepção', 'determination' => 'Determinação',
                    ] as $field => $label): ?>
                        <p><small><?= $label ?></small><strong><?= (int) ($character[$field] ?? 0) ?></strong></p>
                    <?php endforeach ?>
                </div>
            </section>
            <section class="status-section">
                <h3>Status secundários</h3>
                <div class="attribute-grid">
                    <?php foreach ([
                        'initiative' => 'Iniciativa', 'mobility' => 'Mobilidade', 'resistance' => 'Resistência',
                        'luck' => 'Sorte', 'stealth' => 'Furtividade',
                    ] as $field => $label): ?>
                        <p><small><?= $label ?></small><strong><?= (int) ($character[$field] ?? 0) ?></strong></p>
                    <?php endforeach ?>
                </div>
            </section>
            <div class="character-vitals"><span>Ferimentos <b><?= (int) $character['wound_points'] ?></b></span><span>Corrupção <b><?= (int) $character['corruption_points'] ?></b></span><span>XP <b><?= (int) $character['experience_points'] ?></b></span></div>
            <section class="status-section">
                <h3>Ferimentos críticos e condições</h3>
                <?php if ($wounds !== []): ?>
                    <?php foreach ($wounds as $wound): ?>
                        <article class="wound-card">
                            <span class="wound-severity wound-<?= View::escape($wound['severity']) ?>"><?= View::escape(ucfirst($wound['severity'])) ?></span>
                            <h4><?= View::escape($wound['description']) ?></h4>
                            <?php if ($wound['effects'] !== ''): ?><p><small>Efeitos</small><?= nl2br(View::escape($wound['effects'])) ?></p><?php endif ?>
                            <p><small>Registrado em</small><?= View::escape(date('d/m/Y H:i', strtotime($wound['created_at']))) ?></p>
                        </article>
                    <?php endforeach ?>
                <?php else: ?>
                    <p class="command-empty">Nenhum ferimento crítico registrado.</p>
                <?php endif ?>
            </section>
            <?php if ($character['approval_status'] === 'rejected'): ?>
                <details class="entity-edit" open><summary>Corrigir e reenviar ficha</summary>
                    <form method="post" action="<?= APP_BASE ?>/player/campaign/update-rejected-character" class="module-form" enctype="multipart/form-data">
                        <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $campaign['id'] ?>">
                        <label class="wide">Foto do personagem (opcional)<input type="file" name="portrait" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG ou WEBP; até 5 MB.</small></label>
                        <label>Nome<input name="name" required minlength="3" maxlength="120" value="<?= View::escape($character['name']) ?>"></label>
                        <label>Facção<select name="faction_id" required data-faction-select><option value="">Selecione a facção</option><?php foreach ($factions as $faction): ?><option value="<?= (int) $faction['id'] ?>" data-roles="<?= View::escape(json_encode($faction['roles'], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>" <?= (int) $character['faction_id'] === (int) $faction['id'] ? 'selected' : '' ?>><?= View::escape($faction['name']) ?></option><?php endforeach ?></select></label>
                        <label>Origem<input name="origin" maxlength="150" value="<?= View::escape($character['origin']) ?>"></label>
                        <label>Classe ou função<select name="role_name" required data-role-select data-current-role="<?= View::escape($character['role_name']) ?>">
                            <option value="">Escolha a facção primeiro</option>
                            <?php foreach (FactionRoleCatalog::forFaction($character['faction_name'] ?? '') as $role): ?>
                                <option value="<?= View::escape($role) ?>" <?= $character['role_name'] === $role ? 'selected' : '' ?>><?= View::escape($role) ?></option>
                            <?php endforeach ?>
                        </select><small>As opções mudam conforme a facção escolhida.</small></label>
                        <label>Patente<input name="rank_name" maxlength="150" value="<?= View::escape($character['rank_name']) ?>"></label>
                        <label>Idade<input name="age" maxlength="30" value="<?= View::escape($character['age']) ?>"></label>
                        <label class="wide">História<textarea name="backstory" maxlength="10000"><?= View::escape($character['backstory']) ?></textarea></label>
                        <label>Personalidade<textarea name="personality" maxlength="10000"><?= View::escape($character['personality']) ?></textarea></label>
                        <label>Objetivos<textarea name="objectives" maxlength="10000"><?= View::escape($character['objectives']) ?></textarea></label>
                        <button class="button button-gold" type="submit">Reenviar para aprovação</button>
                    </form>
                </details>
            <?php endif ?>
            <?php if ($character['approval_status'] !== 'rejected'): ?><a class="button button-gold" href="<?= APP_BASE ?>/roll?campaign_id=<?= (int) $campaign['id'] ?>">Entrar na mesa e rolar dados</a><?php endif ?>
        </section>
    <?php endif ?>

    <section class="command-panel module-section">
        <div class="command-panel-heading"><div><p class="eyebrow">Correspondência privada</p><h2>Mensagens do mestre</h2></div></div>
        <?php if ($secretMessages !== []): ?>
            <?php foreach ($secretMessages as $message): ?>
                <article class="player-sheet-text">
                    <small><?= View::escape(date('d/m/Y H:i', strtotime($message['created_at']))) ?></small>
                    <h3><?= View::escape($message['title']) ?></h3>
                    <p><?= nl2br(View::escape($message['content'])) ?></p>
                </article>
            <?php endforeach ?>
        <?php else: ?>
            <p class="command-empty">Você não tem mensagens secretas nesta campanha.</p>
        <?php endif ?>
    </section>
</section>
