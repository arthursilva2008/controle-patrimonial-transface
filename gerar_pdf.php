<?php
require_once __DIR__.'/db.php';
require_login();
require_once __DIR__.'/vendor/autoload.php';

$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');
$sectorId = (int)($_GET['sector_id'] ?? 0);

function valid_pdf_date($date) {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
        && checkdate(
            (int)substr($date, 5, 2),
            (int)substr($date, 8, 2),
            (int)substr($date, 0, 4)
        );
}

if (!valid_pdf_date($start) || !valid_pdf_date($end) || $start > $end) {
    exit('Período inválido.');
}

if (!admin()) {
    $sectorId = (int)$_SESSION['user']['sector_id'];
}

$sectorName = 'Todos os setores';

if ($sectorId > 0) {
    $q = $pdo->prepare("SELECT name FROM sectors WHERE id=?");
    $q->execute([$sectorId]);
    $sectorName = $q->fetchColumn();

    if (!$sectorName) {
        exit('Setor inválido.');
    }
}

$where = " WHERE inspection_date BETWEEN ? AND ?";
$params = [$start, $end];

if ($sectorId > 0) {
    $where .= " AND sector_id=?";
    $params[] = $sectorId;
}

$q = $pdo->prepare("SELECT COUNT(*) FROM inspections".$where);
$q->execute($params);
$totalInspections = (int)$q->fetchColumn();

$maintenanceWhere = " WHERE identified_at BETWEEN ? AND ?";
$maintenanceParams = [$start, $end];

if ($sectorId > 0) {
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

$counts = [
    'Pendente' => 0,
    'Em andamento' => 0,
    'Resolvido' => 0
];

foreach ($q->fetchAll() as $row) {
    if (isset($counts[$row['status']])) {
        $counts[$row['status']] = (int)$row['total'];
    }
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
if ($sectorId > 0) {
    $inspectionParams[] = $sectorId;
}
$inspectionBySector->execute($inspectionParams);

$inspectionTotals = [];
foreach ($inspectionBySector->fetchAll() as $row) {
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
if ($sectorId > 0) {
    $maintenanceParams[] = $sectorId;
}
$maintenanceBySector->execute($maintenanceParams);

$maintenanceTotals = [];
foreach ($maintenanceBySector->fetchAll() as $row) {
    $maintenanceTotals[$row['sector_id']] = (int)$row['total'];
}

$html = '
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<style>
    body {
        font-family: DejaVu Sans, sans-serif;
        color: #333;
        font-size: 11px;
    }
    .header {
        border-bottom: 3px solid #b5121b;
        padding-bottom: 12px;
        margin-bottom: 20px;
    }
    h1 {
        color: #b5121b;
        font-size: 21px;
        margin: 0 0 6px;
    }
    h2 {
        color: #333;
        font-size: 15px;
        margin-top: 22px;
    }
    .info {
        background: #f3f3f3;
        padding: 10px;
        line-height: 1.8;
    }
    .resumo {
        width: 100%;
        margin-top: 15px;
        border-collapse: collapse;
    }
    .resumo td {
        width: 25%;
        border: 1px solid #ddd;
        padding: 12px 6px;
        text-align: center;
    }
    .numero {
        display: block;
        font-size: 20px;
        font-weight: bold;
        color: #b5121b;
        margin-top: 6px;
    }
    table.resultados {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    .resultados th {
        background: #b5121b;
        color: white;
        padding: 9px;
        text-align: left;
    }
    .resultados td {
        border: 1px solid #ddd;
        padding: 8px;
    }
    .resultados tr:nth-child(even) {
        background: #f5f5f5;
    }
    .footer {
        margin-top: 30px;
        border-top: 1px solid #ddd;
        padding-top: 8px;
        text-align: center;
        color: #777;
        font-size: 9px;
    }
</style>
</head>
<body>

<div class="header">
    <h1>TRANSFACE</h1>
    <strong>Relatório do Controle Patrimonial</strong>
</div>

<div class="info">
    <strong>Período:</strong> '.date('d/m/Y', strtotime($start)).'
    até '.date('d/m/Y', strtotime($end)).'<br>
    <strong>Setor:</strong> '.h($sectorName).'<br>
    <strong>Data de emissão:</strong> '.date('d/m/Y H:i').'
</div>

<h2>Resumo do período</h2>

<table class="resumo">
<tr>
    <td>Vistorias realizadas
        <span class="numero">'.$totalInspections.'</span>
    </td>
    <td>Manutenções pendentes
        <span class="numero">'.$counts['Pendente'].'</span>
    </td>
    <td>Em andamento
        <span class="numero">'.$counts['Em andamento'].'</span>
    </td>
    <td>Resolvidas
        <span class="numero">'.$counts['Resolvido'].'</span>
    </td>
</tr>
</table>

<h2>Resultados por setor</h2>

<table class="resultados">
<tr>
    <th>Setor</th>
    <th>Vistorias</th>
    <th>Manutenções</th>
</tr>';

foreach ($reportSectors as $s) {
    $id = $s['id'];
    $vistorias = $inspectionTotals[$id] ?? 0;
    $manutencoes = $maintenanceTotals[$id] ?? 0;

    $html .= '<tr>
        <td>'.h($s['name']).'</td>
        <td>'.$vistorias.'</td>
        <td>'.$manutencoes.'</td>
    </tr>';
}

$html .= '
</table>

<div class="footer">
    Transface • Controle Patrimonial
</div>

</body>
</html>';

$options = new \Dompdf\Options();
$options->set('isRemoteEnabled', false);

$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

$filename = 'relatorio_patrimonial_'.$start.'_a_'.$end.'.pdf';

$dompdf->stream($filename, ['Attachment' => true]);
exit;
