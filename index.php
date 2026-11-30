<?php
require_once __DIR__.'/db.php';
require_login();

$sectorId = (int)($_SESSION['user']['sector_id'] ?? 0);

$sectorFilter = admin() ? '' : ' WHERE i.sector_id = '.$sectorId;

$total = (int)$pdo->query("SELECT COUNT(*) FROM inspections i".$sectorFilter)->fetchColumn();

$pending = (int)$pdo->query("SELECT COUNT(*) FROM inspection_items ii JOIN inspections i ON i.id=ii.inspection_id".$sectorFilter." AND ii.status='manutencao'")->fetchColumn();

$sectors = $pdo->query("SELECT s.name, COUNT(i.id) total FROM sectors s LEFT JOIN inspections i ON i.sector_id=s.id GROUP BY s.id ORDER BY s.name")->fetchAll();

$recent = $pdo->query("SELECT i.id,i.created_at,i.responsible,s.name sector FROM inspections i JOIN sectors s ON s.id=i.sector_id".(admin()?'':' WHERE i.sector_id='.$sectorId)." ORDER BY i.created_at DESC LIMIT 8")->fetchAll();

$maintenanceCounts = [
    'Pendente' => 0,
    'Em andamento' => 0,
    'Resolvido' => 0
];

if(admin()) {
    $maintenanceRows = $pdo->query("
        SELECT status, COUNT(*) AS total
        FROM maintenance_requests
        GROUP BY status
    ")->fetchAll();
} else {
    $q = $pdo->prepare("
        SELECT status, COUNT(*) AS total
        FROM maintenance_requests
        WHERE sector_id=?
        GROUP BY status
    ");
    $q->execute([$sectorId]);
    $maintenanceRows = $q->fetchAll();
}

foreach($maintenanceRows as $row) {
    $maintenanceCounts[$row['status']] = (int)$row['total'];
}

require 'header.php';
?>

<main class="wrap">

<section class="card hero">
    <h1>Olá, <?=h($_SESSION['user']['name'])?>!</h1>
    <p class="muted">Acompanhe as vistorias e as condições dos bens materiais.</p>
    <div class="actions">
        <a class="btn" href="nova_vistoria.php">+ Realizar vistoria</a>
        <a class="btn light" href="vistorias.php">Consultar histórico</a>
        <a class="btn light" href="manutencoes.php">Consultar manutenções</a>
    </div>
</section>

<div class="grid">
    <section class="card stat">
        Vistorias registradas
        <b><?=$total?></b>
    </section>

    <section class="card stat">
        Itens sinalizados para manutenção
        <b><?=$pending?></b>
    </section>

    <section class="card stat">
        Seu perfil
        <b style="font-size:20px"><?=admin()?'Administrador':'Vistoriador'?></b>
    </section>
</div>

<section class="card">
    <h2>Controle de manutenções</h2>

    <div class="grid">
        <section class="card stat">
            Manutenções pendentes
            <b><?=$maintenanceCounts['Pendente']?></b>
        </section>

        <section class="card stat">
            Em andamento
            <b><?=$maintenanceCounts['Em andamento']?></b>
        </section>

        <section class="card stat">
            Resolvidas
            <b><?=$maintenanceCounts['Resolvido']?></b>
        </section>
    </div>
</section>

<?php if(admin()): ?>
<section class="card">
    <h2>Vistorias por setor</h2>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Setor</th>
                <th>Vistorias</th>
            </tr>
            <?php foreach($sectors as $s): ?>
            <tr>
                <td><?=h($s['name'])?></td>
                <td><?=$s['total']?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</section>
<?php endif; ?>

<section class="card">
    <h2>Vistorias recentes</h2>

    <?php if(!$recent): ?>
        <p class="muted">Nenhuma vistoria registrada ainda.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Data</th>
                <th>Setor</th>
                <th>Responsável</th>
                <th></th>
            </tr>

            <?php foreach($recent as $r): ?>
            <tr>
                <td><?=date('d/m/Y H:i',strtotime($r['created_at']))?></td>
                <td><?=h($r['sector'])?></td>
                <td><?=h($r['responsible'])?></td>
                <td><a href="detalhe.php?id=<?=$r['id']?>">Abrir</a></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>
</section>

</main>

<div class="footer">Transface • Controle Patrimonial</div>
</body>
</html>
