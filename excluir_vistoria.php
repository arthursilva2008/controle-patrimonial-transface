<?php
require_once __DIR__.'/db.php';
require_login();

if(!admin()) {
    http_response_code(403);
    exit('Apenas administradores podem excluir vistorias.');
}

if($_SERVER['REQUEST_METHOD']!=='POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

check_csrf();

$id=(int)($_POST['id']??0);

if($id<=0) {
    header('Location: vistorias.php');
    exit;
}

try {
    $q=$pdo->prepare("DELETE FROM inspections WHERE id=?");
    $q->execute([$id]);

    if($q->rowCount()===0) {
        header('Location: vistorias.php?notfound=1');
        exit;
    }

    header('Location: vistorias.php?deleted=1');
    exit;

} catch(Throwable $e) {
    http_response_code(500);
    exit('Não foi possível excluir a vistoria. Tente novamente ou contate o administrador.');
}
