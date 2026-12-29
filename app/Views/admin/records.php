<header class="command-header"><div><p class="eyebrow">Mesa IA-<?= str_pad((string) $selectedCampaign['id'],4,'0',STR_PAD_LEFT) ?></p><h1>Registros da campanha</h1><p class="command-intro">Cronologia de descobertas, decisões e consequências com visibilidade controlada.</p></div></header>

<section class="command-panel">
    <div class="command-panel-heading"><div><p class="eyebrow">Novo acontecimento</p><h2>Adicionar registro</h2></div></div>
    <form method="post" enctype="multipart/form-data" action="<?= APP_BASE ?>/admin/records/create" class="module-form">
        <?= Csrf::field() ?><input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
        <label>Título<input name="title" required maxlength="180"></label><label>Categoria<input name="category" required maxlength="50" placeholder="Descoberta, decisão, vitória..."></label>
        <label>Visibilidade<select name="visibility"><option value="participants">Participantes</option><option value="public">Público</option><option value="gm">Exclusivo do mestre</option></select></label>
        <label class="wide">Descrição<textarea name="content" required maxlength="20000" rows="5"></textarea></label>
        <label class="wide">Anexo privado (PDF, JPG, PNG, WEBP ou TXT; até 10 MB)<input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,application/pdf,image/jpeg,image/png,image/webp,text/plain"></label>
        <button class="button button-gold" type="submit">Registrar acontecimento</button>
    </form>
</section>

<section class="command-panel module-section">
    <div class="command-panel-heading"><div><p class="eyebrow">Linha do tempo</p><h2>Registros anteriores</h2></div></div>
    <?php foreach ($records as $record): ?><article class="record-entry">
        <div><small><?= View::escape($record['category']) ?> • <?= View::escape($record['visibility']) ?></small><h3><?= View::escape($record['title']) ?></h3></div>
        <p><?= nl2br(View::escape($record['content'])) ?></p><time><?= View::escape(date('d/m/Y H:i', strtotime($record['created_at']))) ?> • <?= View::escape($record['author_name']) ?></time>
        <?php if (!empty($record['attachment_path'])): ?><a class="button button-outline" download href="<?= APP_BASE ?>/admin/records/download?campaign_id=<?= (int) $selectedCampaign['id'] ?>&amp;record_id=<?= (int) $record['id'] ?>">Baixar anexo privado</a><?php endif ?>
    </article><?php endforeach ?>
    <?php if ($records === []): ?><p class="command-empty">A cronologia ainda não possui registros.</p><?php endif ?>
</section>
