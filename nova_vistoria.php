<?php
require_once __DIR__.'/db.php';
require_login();

$sectors=$pdo->query("SELECT id,name FROM sectors WHERE active=1 ORDER BY name")->fetchAll();

if(!admin()) {
    $sectors=array_values(array_filter($sectors,fn($s)=>(int)$s['id']===(int)$_SESSION['user']['sector_id']));
}

$items=[
    'Ar-condicionado'=>'status',
    'Lâmpadas'=>'quantity',
    'Cadeiras'=>'quantity',
    'Limpeza do ambiente'=>'clean',
    'Televisores'=>'quantity',
    'Estações de trabalho'=>'quantity'
];

$error='';
$inspectionDate=$_POST['inspection_date']??date('Y-m-d');

if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();

    $responsibleRaw=$_POST['responsible']??$_SESSION['user']['name'];
    $notesRaw=$_POST['notes']??'';

    $validText=is_scalar($responsibleRaw)&&is_scalar($notesRaw);

    $responsible=$validText?trim((string)$responsibleRaw):'';
    $notes=$validText?trim((string)$notesRaw):'';

    $validText=$validText
        && mb_strlen($responsible,'UTF-8')>0
        && mb_strlen($responsible,'UTF-8')<=150
        && mb_strlen($notes,'UTF-8')<=10000;

    $sector=(int)($_POST['sector_id']??0);
    $allowed=array_column($sectors,'id');

    $validDate=preg_match('/^\d{4}-\d{2}-\d{2}$/',$inspectionDate)
        && checkdate((int)substr($inspectionDate,5,2),(int)substr($inspectionDate,8,2),(int)substr($inspectionDate,0,4));

    if(!$validDate) {
        $error='Informe uma data válida para a vistoria.';
    } elseif(!in_array($sector,array_map('intval',$allowed),true)) {
        $error='Setor inválido para este usuário.';
    } elseif(!$validText) {
        $error='Confira o responsável (até 150 caracteres) e as observações (até 10.000 caracteres).';
    } else {
        $pdo->beginTransaction();

        try {
            $q=$pdo->prepare("INSERT INTO inspections(sector_id,user_id,inspection_date,responsible,notes) VALUES(?,?,?,?,?)");

            $q->execute([
                $sector,
                $_SESSION['user']['id'],
                $inspectionDate,
                $responsible,
                $notes
            ]);

            $iid=(int)$pdo->lastInsertId();

            $ins=$pdo->prepare("INSERT INTO inspection_items(inspection_id,item_name,status,good_qty,maintenance_qty) VALUES(?,?,?,?,?)");

            foreach($items as $name=>$type){
                $status=$_POST['status'][$name]??'';

                $goodRaw=$_POST['good'][$name]??'0';
                $maintRaw=$_POST['maint'][$name]??'0';

                if(!is_scalar($goodRaw)||!is_scalar($maintRaw)
                    ||filter_var($goodRaw,FILTER_VALIDATE_INT)===false
                    ||filter_var($maintRaw,FILTER_VALIDATE_INT)===false) {
                    throw new Exception('Informe quantidades inteiras válidas.');
                }

                $good=(int)$goodRaw;
                $maint=(int)$maintRaw;

                if($good<0||$maint<0||$good>100000||$maint>100000) {
                    throw new Exception('As quantidades devem estar entre 0 e 100.000.');
                }

                if($type==='status' && !in_array($status,['funcionando','manutencao','nao_possui'],true))
                    throw new Exception('Informe a condição do ar-condicionado.');

                if($type==='clean' && !in_array($status,['boa','regular','ruim'],true))
                    throw new Exception('Informe a condição da limpeza.');

                if($type==='quantity') $status=$maint>0?'manutencao':'bom';

                $ins->execute([$iid,$name,$status,$good,$maint]);
            }

            $pdo->commit();
            header('Location: detalhe.php?id='.$iid.'&saved=1');
            exit;

        } catch(Throwable $e) {
            $pdo->rollBack();
           error_log('Erro ao salvar vistoria: '.$e->getMessage());
           $error='Não foi possível salvar a vistoria. Tente novamente.';
        }
    }
}

require 'header.php';
?>

<main class="wrap">
<section class="card">
<h1>Nova vistoria patrimonial</h1>
<p class="muted">Preencha as condições dos itens encontrados no setor.</p>

<?php if($error): ?>
<div class="notice"><?=h($error)?></div>
<?php endif; ?>

<form method="post">
<?php csrf_field(); ?>

<div class="row">
<div>
<label>Setor</label>
<select name="sector_id" required>
<?php foreach($sectors as $s): ?>
<option value="<?=$s['id']?>" <?=((int)($_POST['sector_id']??0)===(int)$s['id']?'selected':'')?>>
<?=h($s['name'])?>
</option>
<?php endforeach; ?>
</select>
</div>

<div>
<label>Data da vistoria</label>
<input type="date" name="inspection_date" value="<?=h($inspectionDate)?>" required>
</div>

<div>
<label>Funcionário responsável pela vistoria</label>
<input name="responsible" value="<?=h($_POST['responsible']??$_SESSION['user']['name'])?>" required>
</div>
</div>

<?php foreach($items as $name=>$type): ?>
<div class="item">
<h3><?=h($name)?></h3>

<?php if($type==='status'): ?>
<label class="radio"><input type="radio" name="status[<?=h($name)?>]" value="funcionando" required> Funcionando</label>
<label class="radio"><input type="radio" name="status[<?=h($name)?>]" value="manutencao"> Não funcionando / manutenção</label>
<label class="radio"><input type="radio" name="status[<?=h($name)?>]" value="nao_possui"> Não possui</label>

<?php elseif($type==='clean'): ?>
<label class="radio"><input type="radio" name="status[<?=h($name)?>]" value="boa" required> Boa</label>
<label class="radio"><input type="radio" name="status[<?=h($name)?>]" value="regular"> Regular</label>
<label class="radio"><input type="radio" name="status[<?=h($name)?>]" value="ruim"> Ruim</label>

<?php else: ?>
<div class="row">
<div>
<label>Em boas condições / funcionando (quantidade)</label>
<input type="number" min="0" name="good[<?=h($name)?>]" value="<?=h($_POST['good'][$name]??'0')?>" required>
</div>
<div>
<label>Necessitam manutenção (quantidade)</label>
<input type="number" min="0" name="maint[<?=h($name)?>]" value="<?=h($_POST['maint'][$name]??'0')?>" required>
</div>
</div>
<?php endif; ?>
</div>
<?php endforeach; ?>

<label>Observações gerais</label>
<textarea name="notes" placeholder="Descreva defeitos, localização do problema ou outras informações..."><?=h($_POST['notes']??'')?></textarea>

<div class="actions">
<button type="submit">Salvar vistoria</button>
<a class="btn secondary" href="index.php">Cancelar</a>
</div>

</form>
</section>
</main>

<div class="footer">Transface • Controle Patrimonial</div>
</body>
</html>
