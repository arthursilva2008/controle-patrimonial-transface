<?php
require_once __DIR__.'/db.php';
require_login();

$isAdmin=admin();

$sectorFilter=(int)($_GET['sector_id']??0);
$responsible=trim($_GET['responsible']??'');
$startDate=$_GET['start_date']??'';
$endDate=$_GET['end_date']??'';

$error='';
$where=[];
$params=[];

if($isAdmin) {
    $sectors=$pdo->query("
        SELECT DISTINCT s.id,s.name
        FROM sectors s
        JOIN inspections i ON i.sector_id=s.id
        ORDER BY s.name
    ")->fetchAll();

    if($sectorFilter>0) {
        $where[]="i.sector_id=?";
        $params[]=$sectorFilter;
    }
} else {
    $where[]="i.sector_id=?";
    $params[]=(int)($_SESSION['user']['sector_id']??0);
}

if($responsible!=='') {
    $where[]="i.responsible LIKE ?";
    $params[]='%'.$responsible.'%';
}

$validStart=$startDate==='' || (
    preg_match('/^\d{4}-\d{2}-\d{2}$/',$startDate)
    && checkdate((int)substr($startDate,5,2),(int)substr($startDate,8,2),(int)substr($startDate,0,4))
);

$validEnd=$endDate==='' || (
    preg_match('/^\d{4}-\d{2}-\d{2}$/',$endDate)
    && checkdate((int)substr($endDate,5,2),(int)substr($endDate,8,2),(int)substr($endDate,0,4))
);

if(!$validStart || !$validEnd) {
    $error='Informe datas válidas.';
} elseif($startDate!=='' && $endDate!=='' && $startDate>$endDate) {
    $error='A data inicial não pode ser maior que a data final.';
} else {
    if($startDate!=='') {
        $where[]="i.inspection_date>=?";
        $params[]=$startDate;
    }

    if($endDate!=='') {
        $where[]="i.inspection_date<=?";
        $params[]=$endDate;
    }
}

$sql="
SELECT
    i.id,
    i.inspection_date,
    i.created_at,
    i.responsible,
    s.name sector,
    COUNT(ii.id) itens,
    COALESCE(SUM(ii.maintenance_qty),0) pendencias
FROM inspections i
JOIN sectors s ON s.id=i.sector_id
LEFT JOIN inspection_items ii ON ii.inspection_id=i.id
";

if($where) {
    $sql.=" WHERE ".implode(" AND ",$where);
}

$sql.="
GROUP BY i.id,i.inspection_date,i.created_at,i.responsible,s.name
ORDER BY i.inspection_date DESC,i.created_at DESC
";

$q=$pdo->prepare($sql);
$q->execute($params);
$rows=$q->fetchAll();

require 'header.php';
?>

<main class="wrap">
<section class="card">

<h1>Histórico de vistorias</h1>
<p class="muted">Consulte e filtre os registros realizados.</p>

<?php if(isset($_GET['deleted'])): ?>
<div class="notice">Vistoria excluída com sucesso!</div>
<?php endif; ?>

<?php if(isset($_GET['notfound'])): ?>
<div class="notice">A vistoria não foi encontrada.</div>
<?php endif; ?>

<?php if($error): ?>
<div class="notice"><?=h($error)?></div>
<?php endif; ?>

<form method="get">
<div class="row">

<?php if($isAdmin): ?>
<div>
<label>Setor</label>
<select name="sector_id">
<option value="0">Todos os setores</option>
<?php foreach($sectors as $s): ?>
<option value="<?=$s['id']?>" <?=$sectorFilter===(int)$s['id']?'selected':''?>>
<?=h($s['name'])?>
</option>
<?php endforeach; ?>
</select>
</div>
<?php endif; ?>

<div>
<label>Responsável</label>
<input type="text" name="responsible" value="<?=h($responsible)?>" placeholder="Nome do funcionário">
</div>

<div>
<label>Data inicial</label>
<input type="date" name="start_date" value="<?=h($startDate)?>">
</div>

<div>
<label>Data final</label>
<input type="date" name="end_date" value="<?=h($endDate)?>">
</div>

</div>

<div class="actions">
<button type="submit">Filtrar vistorias</button>
<a class="btn secondary" href="vistorias.php">Limpar filtros</a>
</div>
</form>

<h2>Registros encontrados: <?=count($rows)?></h2>

<div class="table-wrap">
<table>
<tr>
<th>Data da vistoria</th>
<th>Setor</th>
<th>Responsável</th>
<th>Itens</th>
<th>Qtd. manutenção</th>
<th>Detalhes</th>
<?php if($isAdmin): ?>
<th>Excluir</th>
<?php endif; ?>
</tr>

<?php foreach($rows as $r): ?>
<tr>
<td><?=date('d/m/Y',strtotime($r['inspection_date']))?></td>
<td><?=h($r['sector'])?></td>
<td><?=h($r['responsible'])?></td>
<td><?=$r['itens']?></td>
<td><?=$r['pendencias']?></td>
<td><a href="detalhe.php?id=<?=$r['id']?>">Ver vistoria</a></td>

<?php if($isAdmin): ?>
<td>
<form method="post" action="excluir_vistoria.php"
onsubmit="return confirm('Tem certeza que deseja excluir esta vistoria? Esta ação não poderá ser desfeita.');">
<?php csrf_field(); ?>
<input type="hidden" name="id" value="<?=$r['id']?>">
<button type="submit">Excluir</button>
</form>
</td>
<?php endif; ?>

</tr>
<?php endforeach; ?>
</table>
</div>

<?php if(!$rows): ?>
<p class="muted">Nenhuma vistoria encontrada com esses filtros.</p>
<?php endif; ?>

</section>
</main>

<div class="footer">Transface • Controle Patrimonial</div>
</body>
</html>
