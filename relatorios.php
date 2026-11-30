<?php
require_once __DIR__.'/db.php';
require_login();

$today = date('Y-m-d');
$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? $today;
$selectedSector = (int)($_GET['sector_id'] ?? 0);
$error = '';

function valid_date($date) {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
        && checkdate(
            (int)substr($date,5,2),
            (int)substr($date,8,2),
            (int)substr($date,0,4)
        );
}

if(!valid_date($start) || !valid_date($end) || $start > $end) {
    $error = 'Informe um período válido.';
    $start = date('Y-m-01');
    $end = $today;
}

if(admin()) {
    $sectors = $pdo->query("SELECT id,name FROM sectors ORDER BY name")->fetchAll();
    $sectorId = $selectedSector;
} else {
    $sectorId = (int)$_SESSION['user']['sector_id'];
    $q = $pdo->prepare("SELECT id,name FROM sectors WHERE id=?");
    $q->execute([$sectorId]);
    $sectors = $q->fetchAll();
    $selectedSector = $sectorId;
}

$where = " WHERE inspection_date BETWEEN ? AND ?";
$params = [$start, $end];

if($sectorId > 0) {
    $where .= " AND sector_id=?";
    $params[] = $sectorId;
}

$q = $pdo->prepare("SELECT COUNT(*) FROM inspections".$where);
$q->execute($params);
$totalInspections = (int)$q->fetchColumn();

$maintenanceWhere = " WHERE identified_at BETWEEN ? AND ?";
$maintenanceParams = [$start, $end];

if($sectorId > 0) {
    $maintenanceWhere .= " AND sector_id=?";
    $maintenanceParams[] = $sectorId;
}

$q = $pdo->prepare("
    SELECT status, COUNT(*) AS total
    FROM maintenance_requests
    ".$maintenanceWhere."
    GROUP BY status
");
$q->execute($maintenanceParams);

$maintenanceCounts = [
    'Pendente' => 0,
    'Em andamento' => 0,
    'Resolvido' => 0
];

foreach($q->fetchAll() as $row) {
    $maintenanceCounts[$row['status']] = (int)$row['total'];
}

$sectorWhere = $sectorId > 0 ? " WHERE id=?" : "";
$sectorParams = $sectorId > 0 ? [$sectorId] : [];

$q = $pdo->prepare("SELECT id,name FROM sectors".$sectorWhere." ORDER BY name");
$q->execute($sectorParams);
$reportSectors = $q->fetchAll();

$inspectionBySector = $pdo->prepare("
    SELECT sector_id, COUNT(*) AS total
    FROM inspections
    WHERE inspection_date BETWEEN ? AND ?
    ".($sectorId > 0 ? "AND sector_id=?" : "")."
    GROUP BY sector_id
");
$inspectionParams = [$start, $end];
if($sectorId > 0) {
    $inspectionParams[] = $sectorId;
}
$inspectionBySector->execute($inspectionParams);

$inspectionTotals = [];
foreach($inspectionBySector->fetchAll() as $row) {
    $inspectionTotals[$row['sector_id']] = (int)$row['total'];
}

$maintenanceBySector = $pdo->prepare("
    SELECT sector_id, COUNT(*) AS total
    FROM maintenance_requests
    WHERE identified_at BETWEEN ? AND ?
    ".($sectorId > 0 ? "AND sector_id=?" : "")."
    GROUP BY sector_id
");
$maintenanceParams = [$start, $end];
if($sectorId > 0) {
    $maintenanceParams[] = $sectorId;
}
$maintenanceBySector->execute($maintenanceParams);

$maintenanceTotals = [];
foreach($maintenanceBySector->fetchAll() as $row) {
    $maintenanceTotals[$row['sector_id']] = (int)$row['total'];
}

require 'header.php';
?>

<main class="wrap">
<section class="card">
    <h1>Relatórios do Controle Patrimonial</h1>
    <p class="muted">Consulte as vistorias e manutenções por período e setor.</p>

    <?php if($error): ?>
        <div class="notice"><?=h($error)?></div>
    <?php endif; ?>

    <form method="get">
        <div class="row">
            <div>
                <label>Data inicial</label>
                <input type="date" name="start" value="<?=h($start)?>" required>
            </div>
            <div>
                <label>Data final</label>
                <input type="date" name="end" value="<?=h($end)?>" required>
            </div>

            <?php if(admin()): ?>
            <div>
                <label>Setor</label>
                <select name="sector_id">
                    <option value="0">Todos os setores</option>
                    <?php foreach($sectors as $s): ?>
                    <option value="<?=$s['id']?>" <?=$selectedSector===(int)$s['id']?'selected':''?>>
                        <?=h($s['name'])?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>

        <div class="actions">
            <button type="submit">Gerar relatório</button>
            <a class="btn secondary" href="relatorios.php">Limpar filtros</a>
            <a class="btn light" href="exportar_relatorio.php?start=<?=h($start)?>&amp;end=<?=h($end)?><?=admin()?'&amp;sector_id='.$sectorId:''?>">Exportar para Excel</a>
            <a class="btn" href="gerar_pdf.php?start=<?=h($start)?>&amp;end=<?=h($end)?><?=admin()?'&amp;sector_id='.$sectorId:''?>">Exportar para PDF</a>
        </div>
    </form>
</section>

<section class="card">
    <h2>Resumo do período</h2>
    <p class="muted">
        Período: <?=date('d/m/Y',strtotime($start))?>
        até <?=date('d/m/Y',strtotime($end))?>
    </p>

    <div class="grid">
        <section class="card stat">
            Vistorias realizadas
            <b><?=$totalInspections?></b>
        </section>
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

<section class="card">
    <h2>Resultados por setor</h2>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Setor</th>
                <th>Vistorias</th>
                <th>Manutenções</th>
            </tr>
            <?php foreach($reportSectors as $s): ?>
            <tr>
                <td><?=h($s['name'])?></td>
                <td><?=($inspectionTotals[$s['id']] ?? 0)?></td>
                <td><?=($maintenanceTotals[$s['id']] ?? 0)?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</section>
</main>

<div class="footer">Transface • Controle Patrimonial</div>
</body>
</html>
