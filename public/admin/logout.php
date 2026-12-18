<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
start_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !valid_csrf($_POST['csrf'] ?? null)) { http_response_code(403); exit('Solicitação inválida.'); }
$_SESSION=[];
$p=session_get_cookie_params();
setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
session_destroy();
header('Location: login.php'); exit;
