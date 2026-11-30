<?php
require_once __DIR__.'/db.php';

if (logged()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $error = 'E-mail ou senha inválidos.';
    } else {
        $q = $pdo->prepare("SELECT * FROM users WHERE email = ? AND active = 1");
        $q->execute([$email]);
        $u = $q->fetch();

        if ($u && password_verify($pass, $u['password'])) {
            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id' => $u['id'],
                'name' => $u['name'],
                'role' => $u['role'],
                'sector_id' => $u['sector_id']
            ];

            header('Location: index.php');
            exit;
        }

        $error = 'E-mail ou senha inválidos.';
    }
}

require 'header.php';
?>

<main class="login card">
    <div class="brand">
        <img src="assets/logo-transface.png" alt="Transface">
        <div>
            <strong>ACESSO AO SISTEMA</strong>
            <small>Controle Patrimonial</small>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="notice"><?=h($error)?></div>
    <?php endif; ?>

    <form method="post">
        <?=csrf_field()?>

        <label>E-mail</label>
        <input type="email" name="email" required autocomplete="username">

        <label>Senha</label>
        <input type="password" name="password" required autocomplete="current-password">

        <div class="actions">
            <button type="submit">Entrar</button>
        </div>
    </form>

    <p class="muted">O acesso é fornecido pelo administrador do sistema.</p>
</main>

<div class="footer">Transface • Sistema interno de controle patrimonial</div>
</body>
</html>
