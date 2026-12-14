        <header class="command-header">
            <div>
                <p class="eyebrow">Administratum • controle de operações</p>
                <h1>Imperial Command Center</h1>
                <p class="command-intro">Gerencie a campanha selecionada e acompanhe seus registros em um único posto de comando.</p>
            </div>
            <?php if ($campaigns !== []): ?>
                <form method="get" action="<?= APP_BASE ?>/admin" class="campaign-picker">
                    <label for="campaign_id">Mesa ativa</label>
                    <div>
                        <select id="campaign_id" name="campaign_id" required>
                            <option value="">Selecione uma mesa</option>
                            <?php foreach ($campaigns as $campaign): ?>
                                <option value="<?= (int) $campaign['id'] ?>" <?= (int) ($selectedCampaign['id'] ?? 0) === (int) $campaign['id'] ? 'selected' : '' ?>>
                                    <?= View::escape($campaign['name']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                        <button class="button button-gold" type="submit">Abrir</button>
                    </div>
                </form>
            <?php endif ?>
        </header>

        <?php if ($selectedCampaign !== null && $stats !== null): ?>
            <section class="command-campaign-banner">
                <div>
                    <span class="command-status"><i></i><?= View::escape($selectedCampaign['status']) ?></span>
                    <h2><?= View::escape($selectedCampaign['name']) ?></h2>
                    <p><?= View::escape($selectedCampaign['description'] ?: 'Nenhuma descrição cadastrada para esta mesa.') ?></p>
                </div>
                <div class="campaign-code">
                    <small>REGISTRO DA MESA</small>
                    <strong>IA-<?= str_pad((string) $selectedCampaign['id'], 4, '0', STR_PAD_LEFT) ?></strong>
                </div>
            </section>

            <section class="command-stats" aria-label="Indicadores da mesa">
                <article><span>Jogadores</span><strong><?= (int) $stats['player_count'] ?></strong></article>
                <article><span>Personagens ativos</span><strong><?= (int) $stats['active_characters'] ?></strong></article>
                <article><span>Feridos</span><strong><?= (int) $stats['injured_characters'] ?></strong></article>
                <article><span>Desaparecidos</span><strong><?= (int) $stats['missing_characters'] ?></strong></article>
                <article><span>Mortos</span><strong><?= (int) $stats['dead_characters'] ?></strong></article>
                <article><span>Operações em andamento</span><strong><?= (int) $stats['active_missions'] ?></strong></article>
                <article><span>Operações concluídas</span><strong><?= (int) $stats['completed_missions'] ?></strong></article>
                <article>
                    <span>Próxima sessão</span>
                    <strong class="stat-date">
                        <?= $stats['next_session'] ? View::escape(date('d/m/Y', strtotime($stats['next_session']))) : '—' ?>
                    </strong>
                </article>
            </section>

            <div class="command-columns">
                <section class="command-panel" aria-labelledby="activity-title">
                    <div class="command-panel-heading">
                        <div><p class="eyebrow">Relatório cronológico</p><h2 id="activity-title">Atividade recente</h2></div>
                        <span class="panel-tag">MESA IA-<?= str_pad((string) $selectedCampaign['id'], 4, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    <?php if ($activity === []): ?>
                        <p class="command-empty">Ainda não há atividade registrada nesta mesa.</p>
                    <?php else: ?>
                        <ol class="activity-list">
                            <?php foreach ($activity as $item): ?>
                                <li>
                                    <span class="activity-dot" aria-hidden="true"></span>
                                    <div>
                                        <strong><?= View::escape($item['activity_title']) ?></strong>
                                        <p><?= View::escape(mb_strimwidth((string) $item['activity_detail'], 0, 170, '…')) ?></p>
                                        <time><?= View::escape(date('d/m/Y H:i', strtotime($item['activity_date']))) ?></time>
                                    </div>
                                </li>
                            <?php endforeach ?>
                        </ol>
                    <?php endif ?>
                </section>

                <section class="command-panel" aria-labelledby="rolls-title">
                    <div class="command-panel-heading">
                        <div><p class="eyebrow">Registros imutáveis</p><h2 id="rolls-title">Últimas rolagens</h2></div>
                    </div>
                    <?php if ($rolls === []): ?>
                        <p class="command-empty">Nenhuma rolagem foi associada a esta mesa ainda.</p>
                    <?php else: ?>
                        <div class="command-rolls">
                            <?php foreach ($rolls as $roll): ?>
                                <article>
                                    <div><strong><?= View::escape($roll['user_name']) ?></strong><small><?= View::escape(date('d/m H:i', strtotime($roll['rolled_at']))) ?></small></div>
                                    <code><?= View::escape($roll['expression']) ?></code>
                                    <strong class="command-roll-total"><?= (int) $roll['total'] ?></strong>
                                    <span class="roll-visibility"><?= View::escape($roll['visibility']) ?></span>
                                </article>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                    <a class="command-secondary-link" href="<?= APP_BASE ?>/admin/dice?campaign_id=<?= (int) $selectedCampaign['id'] ?>">Abrir terminal de dados →</a>
                </section>
            </div>
        <?php else: ?>
            <section class="command-empty-state">
                <span class="empty-seal">IA</span>
                <p class="eyebrow">Nenhuma operação selecionada</p>
                <h2>Abra uma mesa para iniciar o comando</h2>
                <p>Os indicadores e registros aparecerão aqui após a criação ou seleção de uma campanha.</p>
                <?php if ($campaigns !== []): ?>
                    <div class="campaign-list">
                        <?php foreach ($campaigns as $campaign): ?>
                            <a href="<?= APP_BASE ?>/admin?campaign_id=<?= (int) $campaign['id'] ?>">
                                <span><strong><?= View::escape($campaign['name']) ?></strong><small><?= (int) $campaign['player_count'] ?> jogadores • <?= View::escape($campaign['status']) ?></small></span>
                                <b>ABRIR →</b>
                            </a>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </section>
        <?php endif ?>

        <details class="create-campaign">
            <summary>Cadastrar uma nova mesa</summary>
            <form method="post" action="<?= APP_BASE ?>/admin/campaigns">
                <?= Csrf::field() ?>
                <label>Nome da campanha<input name="name" required minlength="3" maxlength="150"></label>
                <label>Descrição<textarea name="description" rows="3" maxlength="10000"></textarea></label>
                <button class="button button-gold" type="submit">Criar mesa</button>
            </form>
        </details>

        <footer class="command-footer">
            <span>IMPERIAL ARCHIVES <b>•</b> CENTRO DE COMANDO</span>
            <span>ACESSO RESTRITO AO MESTRE</span>
        </footer>
