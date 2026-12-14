<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Imperial Command Center - <?= View::escape(APP_NAME) ?></title>
    <meta name="theme-color" content="#101010">
    <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/app.css?v=20261211-icc5">
</head>
<body class="command-body">
<?php if ($success = Session::flash('success')): ?>
    <div class="flash flash-success" role="status"><?= View::escape($success) ?></div>
<?php endif ?>
<?php if ($error = Session::flash('error')): ?>
    <div class="flash flash-error" role="alert"><?= View::escape($error) ?></div>
<?php endif ?>
<div class="command-layout">
    <aside class="command-sidebar">
        <a class="command-brand" href="<?= APP_BASE ?>/admin">
            <span class="command-seal">IA</span>
            <span><strong>Imperial</strong><small>Command Center</small></span>
        </a>
        <div class="command-nav-label">Mesa atual</div>
        <nav class="command-nav" aria-label="Navegação do centro de comando">
            <?php
            $campaignId = (int) ($selectedCampaign['id'] ?? 0);
            $navigation = [
                'overview' => ['Visão geral', '/admin'],
                'characters' => ['Personagens', '/admin/characters'],
                'missions' => ['Missões e operações', '/admin/missions'],
                'dice' => ['Rolagem de dados', '/admin/dice'],
                'inventory' => ['Inventário e equipamentos', '/admin/inventory'],
                'npcs' => ['NPCs e inimigos', '/admin/npcs'],
                'secrets' => ['Arquivos secretos', '/admin/secrets'],
                'records' => ['Registros da campanha', '/admin/records'],
                'sessions' => ['Sessões e calendário', '/admin/sessions'],
                'players' => ['Jogadores', '/admin/players'],
                'settings' => ['Configurações da mesa', '/admin/settings'],
            ];
            ?>
            <?php foreach ($navigation as $key => [$label, $path]): ?>
                <?php if ($campaignId > 0): ?>
                    <a class="<?= ($activeModule ?? 'overview') === $key ? 'selected' : '' ?>" href="<?= APP_BASE . $path ?>?campaign_id=<?= $campaignId ?>"><?= View::escape($label) ?></a>
                <?php elseif ($key === 'overview'): ?>
                    <a class="selected" href="<?= APP_BASE ?>/admin"><?= View::escape($label) ?></a>
                <?php else: ?>
                    <span aria-disabled="true"><?= View::escape($label) ?></span>
                <?php endif ?>
            <?php endforeach ?>
        </nav>
        <div class="command-sidebar-footer">
            <a href="<?= APP_BASE ?>/">Voltar ao arquivo</a>
            <form method="post" action="<?= APP_BASE ?>/logout">
                <?= Csrf::field() ?>
                <button type="submit">Encerrar sessão</button>
            </form>
        </div>
    </aside>
    <main class="command-main">
        <?= $content ?>
    </main>
</div>
<script>window.IMPERIAL_APP_BASE = <?= json_encode(APP_BASE, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<script src="<?= APP_BASE ?>/assets/js/app.js?v=20261213-prod2" defer></script>
</body>
</html>
