<header class="command-header"><div><p class="eyebrow">Acesso exclusivo do mestre</p><h1>Arquivos secretos</h1><p class="command-intro">Documentos confidenciais são consultados somente após autorização no backend.</p></div></header>

<section class="command-panel">
    <div class="command-panel-heading"><div><p class="eyebrow">Arquivo confidencial</p><h2>Registrar documento secreto</h2></div></div>
    <form method="post" action="<?= APP_BASE ?>/admin/secrets/create" class="module-form">
        <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
        <label>Título<input name="title" required maxlength="180"></label><label>Categoria<input name="category" required maxlength="50" placeholder="Reviravolta, NPC, evento futuro..."></label>
        <label class="wide">Conteúdo<textarea name="content" required maxlength="20000" rows="6"></textarea></label><button class="button button-gold" type="submit">Arquivar em sigilo</button>
    </form>
</section>

<section class="command-panel module-section">
    <div class="command-panel-heading"><div><p class="eyebrow">Correspondência privada</p><h2>Enviar mensagem a um jogador</h2></div></div>
    <?php if ($players !== []): ?>
        <form method="post" action="<?= APP_BASE ?>/admin/secrets/message" class="module-form">
            <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
            <label>Destinatário<select name="recipient_id" required><option value="">Selecione o jogador</option><?php foreach ($players as $player): ?><option value="<?= (int) $player['id'] ?>"><?= View::escape($player['name']) ?></option><?php endforeach ?></select></label>
            <label>Título<input name="title" required maxlength="180"></label>
            <label class="wide">Mensagem<textarea name="content" required maxlength="20000" rows="5"></textarea></label>
            <button class="button button-gold" type="submit">Enviar mensagem secreta</button>
        </form>
    <?php else: ?>
        <p class="command-empty">Adicione um jogador à campanha antes de enviar uma mensagem.</p>
    <?php endif ?>
</section>

<section class="module-card-grid module-section">
    <?php foreach ($messages as $message): ?>
        <article class="command-panel secret-card">
            <span class="secret-seal">MENSAGEM ENVIADA</span>
            <small>Para <?= View::escape($message['recipient_name']) ?> • <?= View::escape(date('d/m/Y H:i', strtotime($message['created_at']))) ?></small>
            <h2><?= View::escape($message['title']) ?></h2>
            <p><?= nl2br(View::escape($message['content'])) ?></p>
        </article>
    <?php endforeach ?>
    <?php if ($messages === []): ?><p class="command-empty">Nenhuma mensagem secreta enviada nesta campanha.</p><?php endif ?>
</section>

<section class="module-card-grid module-section">
    <?php foreach ($records as $record): ?><article class="command-panel secret-card"><span class="secret-seal">SIGILOSO</span><small><?= View::escape($record['category']) ?> • <?= View::escape(date('d/m/Y H:i', strtotime($record['created_at']))) ?></small><h2><?= View::escape($record['title']) ?></h2><p><?= nl2br(View::escape($record['content'])) ?></p><time><?= View::escape($record['author_name']) ?></time></article><?php endforeach ?>
    <?php if ($records === []): ?><p class="command-empty">Nenhum segredo arquivado nesta campanha.</p><?php endif ?>
</section>
