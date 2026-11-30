<?php
require_once __DIR__.'/db.php';
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?=h($config['app_name'])?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="top">
    <div class="brand">
        <img src="assets/logo-transface.png" alt="Logo Transface">
        <div>
            <strong>CONTROLE PATRIMONIAL</strong>
            <small>Transface • Vistorias e manutenção</small>
        </div>
    </div>

    <nav>
        <?php if(logged()): ?>

            <a href="index.php">Painel</a>
            <a href="nova_vistoria.php">Nova vistoria</a>
            <a href="vistorias.php">Histórico</a>
            <a href="nova_manutencao.php">Manutenções</a>
            <a href="manutencoes.php">Histórico de manutenções</a>

            <?php if(admin()): ?>
                <a href="relatorios.php">Relatórios</a>
                <a href="usuarios.php">Usuários</a>
            <?php endif; ?>

            <a href="logout.php">Sair</a>

        <?php endif; ?>
    </nav>
</header>
