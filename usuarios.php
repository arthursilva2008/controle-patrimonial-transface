<?php
require_once __DIR__.'/db.php';
require_login();

if(!admin()) {
    http_response_code(403);
    exit('Acesso restrito ao administrador.');
}

$msg = '';
$msgType = 'notice';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'inspector';
    $sector = (int)($_POST['sector_id'] ?? 0);

    if($name === '' || strlen($name) > 150) {
        $msg = 'Informe um nome válido.';
    } elseif(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $msg = 'Informe um e-mail válido.';
    } elseif(strlen($password) < 8) {
        $msg = 'A senha deve ter pelo menos 8 caracteres.';
    } elseif(!in_array($role,['admin','inspector'],true)) {
        $msg = 'Perfil inválido.';
    } else {
        if($role === 'inspector') {
            $check = $pdo->prepare(
                "SELECT id FROM sectors WHERE id=? AND active=1"
            );
            $check->execute([$sector]);

            if(!$check->fetch()) {
                $msg = 'Selecione um setor ativo.';
            }
        }

        if($msg === '') {
            try {
                $q = $pdo->prepare("
                    INSERT INTO users(name,email,password,role,sector_id)
                    VALUES(?,?,?,?,?)
                ");

                $q->execute([
                    $name,
                    $email,
                    password_hash($password,PASSWORD_DEFAULT),
                    $role,
                    $role === 'admin' ? null : $sector
                ]);

                $msg = 'Usuário cadastrado com sucesso!';
                $msgType = 'notice ok';

            } catch(PDOException $e) {
                if($e->getCode() === '23000') {
                    $msg = 'Este e-mail já está cadastrado.';
                } else {
                    error_log('Erro ao cadastrar usuário: '.$e->getMessage());
                    $msg = 'Não foi possível cadastrar o usuário. Tente novamente.';
                }
            }
        }
    }
}

$sectors = $pdo->query("
    SELECT id,name FROM sectors
    WHERE active=1 ORDER BY name
")->fetchAll();

$users = $pdo->query("
    SELECT u.name,u.email,u.role,u.active,s.name sector
    FROM users u
    LEFT JOIN sectors s ON s.id=u.sector_id
    ORDER BY u.name
")->fetchAll();

require 'header.php';
?>

<main class="wrap">

<section class="card">
<h1>Gerenciar usuários</h1>
<p class="muted">Crie acessos para os funcionários e responsáveis por setor.</p>

<?php if($msg): ?>
<div class="<?=h($msgType)?>"><?=h($msg)?></div>
<?php endif; ?>

<form method="post">
<?php csrf_field(); ?>

<div class="row">

<div>
<label>Nome</label>
<input name="name" maxlength="150" required>
</div>

<div>
<label>E-mail</label>
<input type="email" name="email" maxlength="190" required>
</div>

<div>
<label>Senha inicial (mínimo 8 caracteres)</label>
<input type="password" name="password" minlength="8" required>
</div>

<div>
<label>Perfil</label>
<select name="role">
<option value="inspector">Vistoriador</option>
<option value="admin">Administrador</option>
</select>
</div>

<div>
<label>Setor do vistoriador</label>
<select name="sector_id">
<?php foreach($sectors as $s): ?>
<option value="<?=$s['id']?>"><?=h($s['name'])?></option>
<?php endforeach; ?>
</select>
</div>

</div>

<div class="actions">
<button type="submit">Cadastrar usuário</button>
</div>
</form>
</section>

<section class="card">
<h2>Usuários cadastrados</h2>

<div class="table-wrap">
<table>
<tr>
<th>Nome</th>
<th>E-mail</th>
<th>Perfil</th>
<th>Setor</th>
</tr>

<?php foreach($users as $u): ?>
<tr>
<td><?=h($u['name'])?></td>
<td><?=h($u['email'])?></td>
<td><?=h($u['role'])?></td>
<td><?=h($u['sector']??'Todos')?></td>
</tr>
<?php endforeach; ?>

</table>
</div>
</section>

</main>

<div class="footer">Transface • Controle Patrimonial</div>
</body>
</html>
