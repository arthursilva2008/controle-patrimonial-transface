<?php
require_once __DIR__.'/db.php';
require_login();

$error = '';
$saved = isset($_GET['saved']);

if(admin()) {
    $sectors = $pdo->query("SELECT id,name FROM sectors WHERE active=1 ORDER BY name")->fetchAll();
} else {
    $q = $pdo->prepare("SELECT id,name FROM sectors WHERE active=1 AND id=?");
    $q->execute([(int)$_SESSION['user']['sector_id']]);
    $sectors = $q->fetchAll();
}

$allowed = array_map('intval', array_column($sectors,'id'));

$inspections = [];
if(count($allowed)) {
    $marks = implode(',', array_fill(0,count($allowed),'?'));
    $q = $pdo->prepare("
        SELECT i.id, i.inspection_date, s.name AS sector
        FROM inspections i
        JOIN sectors s ON s.id=i.sector_id
        WHERE i.sector_id IN ($marks)
        ORDER BY i.inspection_date DESC, i.id DESC
        LIMIT 200
    ");
    $q->execute($allowed);
    $inspections = $q->fetchAll();
}

$sector = (int)($_POST['sector_id'] ?? ($allowed[0] ?? 0));
$itemRaw = $_POST['item_name'] ?? '';
$descriptionRaw = $_POST['description'] ?? '';
$identifiedAt = $_POST['identified_at'] ?? date('Y-m-d');
$responsibleRaw = $_POST['responsible'] ?? '';
$inspectionId = (int)($_POST['inspection_id'] ?? 0);

$item = is_scalar($itemRaw) ? trim((string)$itemRaw) : '';
$description = is_scalar($descriptionRaw) ? trim((string)$descriptionRaw) : '';
$responsible = is_scalar($responsibleRaw) ? trim((string)$responsibleRaw) : '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $validDate = is_string($identifiedAt)
        && preg_match('/^\d{4}-\d{2}-\d{2}$/',$identifiedAt)
        && checkdate(
            (int)substr($identifiedAt,5,2),
            (int)substr($identifiedAt,8,2),
            (int)substr($identifiedAt,0,4)
        );

    if(!in_array($sector,$allowed,true)) {
        $error = 'Setor inválido para este usuário.';
    } elseif($item === '' || mb_strlen($item,'UTF-8') > 120) {
        $error = 'Informe o item com problema (até 120 caracteres).';
    } elseif($description === '' || mb_strlen($description,'UTF-8') > 10000) {
        $error = 'Descreva o problema encontrado (até 10.000 caracteres).';
    } elseif(mb_strlen($responsible,'UTF-8') > 150) {
        $error = 'O responsável deve ter no máximo 150 caracteres.';
    } elseif(!$validDate) {
        $error = 'Informe uma data válida.';
    } else {
        if($inspectionId > 0) {
            $check = $pdo->prepare(
                "SELECT id FROM inspections WHERE id=? AND sector_id=?"
            );
            $check->execute([$inspectionId,$sector]);

            if(!$check->fetch()) {
                $error = 'A vistoria selecionada não pertence ao setor informado.';
            }
        }

        if(!$error) {
            try {
                $q = $pdo->prepare("
                    INSERT INTO maintenance_requests
                    (inspection_id,sector_id,item_name,description,identified_at,responsible,created_by)
                    VALUES(?,?,?,?,?,?,?)
                ");

                $q->execute([
                    $inspectionId > 0 ? $inspectionId : null,
                    $sector,
                    $item,
                    $description,
                    $identifiedAt,
                    $responsible !== '' ? $responsible : null,
                    $_SESSION['user']['id']
                ]);

                header('Location: nova_manutencao.php?saved=1');
                exit;

            } catch(Throwable $e) {
                $error = 'Não foi possível salvar a manutenção. Tente novamente.';
            }
        }
    }
}

require 'header.php';
?>

<main class="wrap">
<section class="card">
<h1>Nova manutenção</h1>
<p class="muted">Registre um problema encontrado e acompanhe sua resolução.</p>

<?php if($saved): ?>
<div class="notice ok">Manutenção cadastrada com sucesso!</div>
<?php endif; ?>

<?php if($error): ?>
<div class="notice"><?=h($error)?></div>
<?php endif; ?>

<form method="post">
<?php csrf_field(); ?>

<label>Setor</label>
<select name="sector_id" required>
<?php foreach($sectors as $s): ?>
<option value="<?=$s['id']?>" <?=($sector===(int)$s['id']?'selected':'')?>>
<?=h($s['name'])?>
</option>
<?php endforeach; ?>
</select>

<label>Vistoria relacionada (opcional)</label>
<select name="inspection_id">
<option value="0">Nenhuma vistoria relacionada</option>
<?php foreach($inspections as $v): ?>
<option value="<?=$v['id']?>" <?=($inspectionId===(int)$v['id']?'selected':'')?>>
Vistoria #<?=$v['id']?> - <?=h($v['sector'])?> - <?=date('d/m/Y',strtotime($v['inspection_date']))?>
</option>
<?php endforeach; ?>
</select>

<label>Item com problema</label>
<input name="item_name" maxlength="120" value="<?=h($item)?>" placeholder="Ex.: Ar-condicionado, cadeira, lâmpada..." required>

<label>Descrição do problema</label>
<textarea name="description" maxlength="10000" required placeholder="Descreva o defeito encontrado..."><?=h($description)?></textarea>

<div class="row">
<div>
<label>Data em que foi identificado</label>
<input type="date" name="identified_at" value="<?=h($identifiedAt)?>" required>
</div>
<div>
<label>Responsável pela manutenção</label>
<input name="responsible" maxlength="150" value="<?=h($responsible)?>" placeholder="Nome do responsável (opcional)">
</div>
</div>

<div class="actions">
<button type="submit">Cadastrar manutenção</button>
<a class="btn secondary" href="index.php">Cancelar</a>
</div>
</form>
</section>
</main>

<div class="footer">Transface • Controle Patrimonial</div>
</body>
</html>
