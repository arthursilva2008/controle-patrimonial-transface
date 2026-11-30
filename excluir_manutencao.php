<?php
require_once __DIR__.'/db.php';
require_login();

if(!admin()) {
    http_response_code(403);
    exit('Apenas administradores podem excluir manutenções.');
}

if($_SERVER['REQUEST_METHOD']!=='POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

check_csrf();

$id=(int)($_POST['id']??0);

if($id<=0) {
    header('Location: manutencoes.php');
    exit;
}

try {
    $q=$pdo->prepare("DELETE FROM maintenance_requests WHERE id=?");
    $q->execute([$id]);

    if($q->rowCount()===0) {
        header('Location: manutencoes.php?notfound=1');
        exit;
    }

    header('Location: manutencoes.php?deleted=1');
    exit;

} catch(Throwable $e) {
    error_log('Erro ao excluir manutenção: '.$e->getMessage());
    http_response_code(500);
    exit('Não foi possível excluir a manutenção. Tente novamente ou contate o administrador.');
}
