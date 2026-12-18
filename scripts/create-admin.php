<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
$username = trim($argv[1] ?? '');
if (!preg_match('/^[a-zA-Z0-9_.-]{3,100}$/D',$username)) { fwrite(STDERR,"Uso: php scripts/create-admin.php gabriella\n"); exit(1); }
$password = rtrim((string)fgets(STDIN), "\r\n");
if (strlen($password) < 12 || strlen($password) > 72) { fwrite(STDERR,"A senha deve ter entre 12 e 72 bytes.\n"); exit(1); }
try {
    $stmt = db()->prepare('INSERT INTO admin_users (username,password_hash) VALUES (?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)');
    $stmt->execute([$username,password_hash($password,PASSWORD_DEFAULT)]);
    fwrite(STDOUT,"Usuário criado ou senha atualizada.\n");
} catch(Throwable $e) { safe_error($e); fwrite(STDERR,"Não foi possível criar o usuário. Verifique o banco e a configuração.\n"); exit(1); }
