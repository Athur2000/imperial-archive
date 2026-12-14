<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::escape($title ?? APP_NAME) ?> - Imperial Archives</title>
    <meta name="theme-color" content="#101010">
    <link rel="stylesheet" href="<?= APP_BASE ?>/assets/css/app.css?v=20261212-auth1">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= APP_BASE ?>/" aria-label="Página inicial">
        <span class="brand-mark">IA</span>
        <span>
            <strong>Imperial Archives</strong>
            <small>Administratum da Campanha</small>
        </span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav">Menu</button>
    <nav id="main-nav" class="main-nav" aria-label="Navegação principal">
        <a href="<?= APP_BASE ?>/">Início</a>
        <a href="<?= APP_BASE ?>/factions">Facções</a>
        <?php if (Auth::check()): ?>
            <?php if (Auth::hasRole('admin', 'mestre')): ?>
                <a href="<?= APP_BASE ?>/admin">Painel do Mestre</a>
            <?php elseif (Auth::hasRole('player')): ?>
                <a href="<?= APP_BASE ?>/player">Minha campanha</a>
            <?php endif ?>
            <a href="<?= APP_BASE ?>/roll">Dados</a>
            <a href="<?= APP_BASE ?>/profile"><?= View::escape(Auth::user()['name']) ?></a>
            <form method="post" action="<?= APP_BASE ?>/logout" class="inline-form">
                <?= Csrf::field() ?>
                <button class="link-button" type="submit">Sair</button>
            </form>
        <?php else: ?>
            <a class="nav-action" href="<?= APP_BASE ?>/login">Entrar</a>
        <?php endif ?>
    </nav>
</header>

<?php if ($success = Session::flash('success')): ?>
    <div class="flash flash-success" role="status"><?= View::escape($success) ?></div>
<?php endif ?>
<?php if ($error = Session::flash('error')): ?>
    <div class="flash flash-error" role="alert"><?= View::escape($error) ?></div>
<?php endif ?>

<main>
    <?= $content ?>
</main>

<footer class="imperial-footer">
    <div>
        <span class="seal">⚜</span>
        <p>Na escuridão do futuro distante, apenas os registros sobrevivem.</p>
    </div>
    <small>Que o Imperador seja testemunha de nossos feitos.</small>
</footer>
<script>window.IMPERIAL_APP_BASE = <?= json_encode(APP_BASE, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<script src="<?= APP_BASE ?>/assets/js/app.js?v=20261213-prod2" defer></script>
</body>
</html>
