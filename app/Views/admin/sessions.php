<header class="command-header"><div><p class="eyebrow">Mesa IA-<?= str_pad((string) $selectedCampaign['id'],4,'0',STR_PAD_LEFT) ?></p><h1>Sessões e calendário</h1><p class="command-intro">Agende sessões e registre acontecimentos vinculados a cada encontro.</p></div></header>

<section class="module-columns">
    <details class="create-campaign" open><summary>Agendar sessão</summary>
        <form method="post" action="<?= APP_BASE ?>/admin/sessions/create" class="module-form">
            <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
            <label>Título<input name="title" required maxlength="150"></label><label>Data<input type="date" name="session_date"></label>
            <label class="wide">Pauta ou resumo<textarea name="summary" maxlength="10000"></textarea></label><button class="button button-gold" type="submit">Salvar sessão</button>
        </form>
    </details>
    <section class="command-panel"><div class="command-panel-heading"><div><p class="eyebrow">Calendário</p><h2>Encontros agendados</h2></div></div>
        <?php $upcoming = array_filter($sessions, static fn(array $session): bool => $session['session_date'] !== null && $session['session_date'] >= date('Y-m-d')); ?>
        <?php foreach ($upcoming as $session): ?><article class="activity-row"><strong><?= View::escape($session['title']) ?></strong><time><?= View::escape(date('d/m/Y', strtotime($session['session_date']))) ?></time><span><?= View::escape($session['summary']) ?></span></article><?php endforeach ?>
        <?php if ($upcoming === []): ?><p class="command-empty">Nenhuma sessão futura agendada.</p><?php endif ?>
    </section>
</section>

<section class="command-panel module-section"><div class="command-panel-heading"><div><p class="eyebrow">Arquivo de sessões</p><h2>Encontros anteriores e agendados</h2></div></div>
    <?php foreach ($sessions as $session): ?><article class="record-entry"><small><?= $session['session_date'] ? View::escape(date('d/m/Y', strtotime($session['session_date']))) : 'Data não definida' ?></small><h3><?= View::escape($session['title']) ?></h3><p><?= nl2br(View::escape($session['summary'])) ?></p></article><?php endforeach ?>
    <?php if ($sessions === []): ?><p class="command-empty">Nenhuma sessão cadastrada.</p><?php endif ?>
</section>

<section class="command-panel module-section"><div class="command-panel-heading"><div><p class="eyebrow">Diário</p><h2>Registrar acontecimento</h2></div></div>
    <?php if ($sessions === []): ?><p class="command-empty">Agende ou registre uma sessão antes de adicionar acontecimentos.</p><?php else: ?>
    <form method="post" action="<?= APP_BASE ?>/admin/sessions/logs" class="module-form">
        <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
        <label>Sessão<select name="session_id" required><?php foreach ($sessions as $session): ?><option value="<?= (int) $session['id'] ?>"><?= View::escape($session['title']) ?> — <?= $session['session_date'] ? View::escape($session['session_date']) : 'sem data' ?></option><?php endforeach ?></select></label>
        <label>Tipo<input name="log_type" required maxlength="50" placeholder="Evento, descoberta, combate..."></label>
        <label>Visibilidade<select name="visibility"><option value="participants">Participantes</option><option value="public">Público</option><option value="gm">Exclusivo do mestre</option></select></label>
        <label class="wide">Descrição<textarea name="description" required maxlength="10000"></textarea></label><button class="button button-gold" type="submit">Registrar no diário</button>
    </form><?php endif ?>
</section>

<section class="command-panel module-section"><div class="command-panel-heading"><div><p class="eyebrow">Eventos do diário</p><h2>Registros das sessões</h2></div></div>
    <?php foreach ($logs as $log): ?><article class="activity-row"><strong><?= View::escape($log['log_type']) ?> — <?= View::escape($log['session_title']) ?></strong><span><?= View::escape($log['visibility']) ?></span><p><?= nl2br(View::escape($log['description'])) ?></p><time><?= View::escape($log['created_at']) ?></time></article><?php endforeach ?>
    <?php if ($logs === []): ?><p class="command-empty">Nenhum acontecimento registrado.</p><?php endif ?>
</section>
