<?php
require_once __DIR__.'/db.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$saved = isset($_GET['saved']);
$error = '';

$q = $pdo->prepare("
    SELECT m.*, s.name AS sector_name, u.name AS creator_name
    FROM maintenance_requests m
    JOIN sectors s ON s.id=m.sector_id
    JOIN users u ON u.id=m.created_by
    WHERE m.id=?
");
$q->execute([$id]);
$m = $q->fetch();

if(!$m) {
    http_response_code(404);
    exit('Manutenção não encontrada.');
}

if(!admin() && (int)$m['sector_id'] !== (int)$_SESSION['user']['sector_id']) {
    http_response_code(403);
    exit('Acesso restrito ao seu setor.');
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if(!admin()) {
        http_response_code(403);
        exit('Somente o administrador pode atualizar a manutenção.');
    }

    $status = $_POST['status'] ?? '';
    $responsible = trim($_POST['responsible'] ?? '');
    $resolution = trim($_POST['resolution_notes'] ?? '');

    $validStatuses = ['Pendente','Em andamento','Resolvido'];

    if(!in_array($status, $validStatuses, true)) {
        $error = 'Situação inválida.';
    } elseif(strlen($responsible) > 150) {
        $error = 'O nome do responsável é muito longo.';
    } else {
        $resolvedAt = $status === 'Resolvido'
            ? ($m['resolved_at'] ?: date('Y-m-d H:i:s'))
            : null;

        $update = $pdo->prepare("
            UPDATE maintenance_requests
            SET status=?, responsible=?, resolution_notes=?, resolved_at=?
            WHERE id=?
        ");

        $update->execute([
            $status,
            $responsible !== '' ? $responsible : null,
            $resolution !== '' ? $resolution : null,
            $resolvedAt,
            $id
        ]);

        header('Location: detalhe_manutencao.php?id='.$id.'&saved=1');
        exit;
    }
}

require 'header.php';
?>

<main class="wrap">
<section class="card">
    <h1>Detalhes da manutenção #<?=$m['id']?></h1>

    <?php if($saved): ?>
        <div class="notice ok">Manutenção atualizada com sucesso!</div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="notice"><?=h($error)?></div>
    <?php endif; ?>

    <p><strong>Setor:</strong> <?=h($m['sector_name'])?></p>
    <p><strong>Item:</strong> <?=h($m['item_name'])?></p>
    <p><strong>Problema identificado:</strong><br><?=nl2br(h($m['description']))?></p>
    <p><strong>Data de identificação:</strong> <?=date('d/m/Y',strtotime($m['identified_at']))?></p>
    <p><strong>Cadastrado por:</strong> <?=h($m['creator_name'])?></p>

    <hr>

    <h2>Acompanhamento da manutenção</h2>

    <?php if(admin()): ?>
    <form method="post">
        <?php csrf_field(); ?>

        <label>Situação</label>
        <select name="status" required>
            <?php foreach(['Pendente','Em andamento','Resolvido'] as $s): ?>
                <option value="<?=h($s)?>" <?=$m['status']===$s?'selected':''?>>
                    <?=h($s)?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Responsável pela manutenção</label>
        <input name="responsible" maxlength="150" value="<?=h($m['responsible'] ?? '')?>">

        <label>Descrição da solução ou serviço realizado</label>
        <textarea name="resolution_notes"><?=h($m['resolution_notes'] ?? '')?></textarea>

        <div class="actions">
            <button type="submit">Salvar atualização</button>
            <a class="btn secondary" href="manutencoes.php">Voltar</a>
        </div>
    </form>
    <?php else: ?>
        <p><strong>Situação:</strong> <?=h($m['status'])?></p>
        <p><strong>Responsável:</strong> <?=h($m['responsible'] ?: 'Não definido')?></p>
        <p><strong>Observação da resolução:</strong><br><?=nl2br(h($m['resolution_notes'] ?: 'Ainda não informado'))?></p>
        <a class="btn secondary" href="manutencoes.php">Voltar</a>
    <?php endif; ?>
</section>
</main>

<div class="footer">Transface • Controle Patrimonial</div>
</body>
</html>
