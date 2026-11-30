<?php
require_once __DIR__.'/db.php';
require_login();

$status = $_GET['status'] ?? '';
$validStatuses = ['Pendente','Em andamento','Resolvido'];

$sql = "
    SELECT m.*, s.name AS sector_name, u.name AS creator_name
    FROM maintenance_requests m
    JOIN sectors s ON s.id=m.sector_id
    JOIN users u ON u.id=m.created_by
";

$params = [];
$where = [];

if(!admin()) {
    $where[] = 'm.sector_id=?';
    $params[] = (int)$_SESSION['user']['sector_id'];
}

if(in_array($status,$validStatuses,true)) {
    $where[] = 'm.status=?';
    $params[] = $status;
}

if($where) {
    $sql .= ' WHERE '.implode(' AND ',$where);
}

$sql .= " ORDER BY
    CASE m.status
        WHEN 'Pendente' THEN 1
        WHEN 'Em andamento' THEN 2
        ELSE 3
    END,
    m.identified_at DESC,
    m.id DESC
";

$q = $pdo->prepare($sql);
$q->execute($params);
$maintenance = $q->fetchAll();

require 'header.php';
?>

<main class="wrap">
<section class="card">
<div class="actions" style="justify-content:space-between;align-items:center">
    <div>
        <h1>Histórico de manutenções</h1>
        <p class="muted">Acompanhe os problemas identificados e suas resoluções.</p>
    </div>
    <a class="btn" href="nova_manutencao.php">+ Nova manutenção</a>
</div>

<form method="get" class="row">
    <div>
        <label>Filtrar por situação</label>
        <select name="status">
            <option value="">Todas as situações</option>
            <?php foreach($validStatuses as $s): ?>
            <option value="<?=h($s)?>" <?=$status===$s?'selected':''?>>
                <?=h($s)?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="actions">
        <button type="submit">Filtrar</button>
        <a class="btn secondary" href="manutencoes.php">Limpar</a>
    </div>
</form>
</section>

<section class="card">
<h2>Manutenções registradas (<?=count($maintenance)?>)</h2>

<?php if(!$maintenance): ?>
<p class="muted">Nenhuma manutenção encontrada.</p>
<?php else: ?>
<div class="table-wrap">
<table>
<thead>
<tr>
    <th>Data</th>
    <th>Setor</th>
    <th>Item</th>
    <th>Responsável</th>
    <th>Situação</th>
    <th>Ação</th>
</tr>
</thead>
<tbody>
<?php foreach($maintenance as $m): ?>
<tr>
    <td><?=date('d/m/Y',strtotime($m['identified_at']))?></td>
    <td><?=h($m['sector_name'])?></td>
    <td><?=h($m['item_name'])?></td>
    <td><?=h($m['responsible'] ?: 'Não definido')?></td>
    <td>
        <?php if($m['status']==='Resolvido'): ?>
            <span class="pill ok">Resolvido</span>
        <?php else: ?>
            <span class="pill"><?=h($m['status'])?></span>
        <?php endif; ?>
    </td>
    <td>
        <a href="detalhe_manutencao.php?id=<?=$m['id']?>">Abrir detalhes</a>

        <?php if(admin()): ?>
        <form method="post" action="excluir_manutencao.php"
              onsubmit="return confirm('Tem certeza que deseja excluir esta manutenção?');"
              style="display:inline">
            <?php csrf_field(); ?>
            <input type="hidden" name="id" value="<?=$m['id']?>">
            <button type="submit" class="btn secondary">Excluir</button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</section>
</main>

<div class="footer">Transface • Controle Patrimonial</div>
</body>
</html>
