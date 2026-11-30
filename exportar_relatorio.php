<?php
require_once __DIR__.'/db.php';
require_login();

function valid_export_date($date) {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
        && checkdate(
            (int)substr($date,5,2),
            (int)substr($date,8,2),
            (int)substr($date,0,4)
        );
}

$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');
$sectorId = (int)($_GET['sector_id'] ?? 0);

if(!valid_export_date($start) || !valid_export_date($end) || $start > $end) {
    exit('Período inválido.');
}

if(!admin()) {
    $sectorId = (int)$_SESSION['user']['sector_id'];
}

$sql = "SELECT id,name FROM sectors";
$params = [];

if($sectorId > 0) {
    $sql .= " WHERE id=?";
    $params[] = $sectorId;
}

$sql .= " ORDER BY name";

$q = $pdo->prepare($sql);
$q->execute($params);
$sectors = $q->fetchAll();

if($sectorId > 0 && !$sectors) {
    exit('Setor inválido.');
}

$filename = 'relatorio_patrimonial_'.$start.'_a_'.$end.'.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');

$output = fopen('php://output', 'w');

fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, ['RELATORIO DO CONTROLE PATRIMONIAL - TRANSFACE'], ';');
fputcsv($output, ['Periodo', date('d/m/Y',strtotime($start)).' ate '.date('d/m/Y',strtotime($end))], ';');
fputcsv($output, [], ';');
fputcsv($output, [
    'Setor',
    'Vistorias',
    'Manutencoes pendentes',
    'Em andamento',
    'Resolvidas',
    'Total de manutencoes'
], ';');

foreach($sectors as $s) {
    $q = $pdo->prepare("
        SELECT COUNT(*)
        FROM inspections
        WHERE sector_id=?
        AND inspection_date BETWEEN ? AND ?
    ");
    $q->execute([$s['id'],$start,$end]);
    $inspections = (int)$q->fetchColumn();

    $q = $pdo->prepare("
        SELECT status, COUNT(*) AS total
        FROM maintenance_requests
        WHERE sector_id=?
        AND identified_at BETWEEN ? AND ?
        GROUP BY status
    ");
    $q->execute([$s['id'],$start,$end]);

    $counts = [
        'Pendente' => 0,
        'Em andamento' => 0,
        'Resolvido' => 0
    ];

    foreach($q->fetchAll() as $row) {
        $counts[$row['status']] = (int)$row['total'];
    }

    $maintenanceTotal = array_sum($counts);

    fputcsv($output, [
        $s['name'],
        $inspections,
        $counts['Pendente'],
        $counts['Em andamento'],
        $counts['Resolvido'],
        $maintenanceTotal
    ], ';');
}

fclose($output);
exit;
