<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
browser_headers();
$error = '';
try {
    start_session();
    if (logged_in()) { header('Location: index.php'); exit; }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!valid_csrf($_POST['csrf'] ?? null)) { $error='Sessão expirada. Tente novamente.'; }
        else {
            $username=is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
            $password=is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $ipKey=hash('sha256', 'login:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            $pdo=db();
            $q=$pdo->prepare("INSERT INTO login_attempts(attempt_key,attempts,window_start) VALUES (?,1,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE attempts=IF(window_start < UTC_TIMESTAMP()-INTERVAL 15 MINUTE,1,attempts+1),window_start=IF(window_start < UTC_TIMESTAMP()-INTERVAL 15 MINUTE,UTC_TIMESTAMP(),window_start)");
            $q->execute([$ipKey]);
            $q=$pdo->prepare('SELECT attempts FROM login_attempts WHERE attempt_key=?'); $q->execute([$ipKey]);
            if ((int)$q->fetchColumn()>10) { $error='Muitas tentativas. Tente novamente em 15 minutos.'; }
            else {
                $q=$pdo->prepare('SELECT id,username,password_hash FROM admin_users WHERE username=?'); $q->execute([$username]); $admin=$q->fetch();
                if (strlen($password)<=72 && $admin && password_verify($password,$admin['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION=['admin_id'=>$admin['id'],'admin_username'=>$admin['username'],'last_activity'=>time(),'csrf'=>bin2hex(random_bytes(32))];
                    $pdo->prepare('DELETE FROM login_attempts WHERE attempt_key=?')->execute([$ipKey]);
                    header('Location: index.php'); exit;
                }
                $error='Usuário ou senha incorretos.';
            }
        }
    }
    $token=csrf();
} catch(Throwable $e) { safe_error($e); $error='Painel temporariamente indisponível. Verifique a configuração.'; $token=''; }
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Entrar | Gabriella Firmino</title><link rel="stylesheet" href="style.css"></head><body class="login-page"><main class="login-card"><div class="brand">Gabriella Firmino<small>MÚSICA & ADORAÇÃO</small></div><h1>Área administrativa</h1><p class="sub">Acesse os questionários recebidos.</p><?php if($error): ?><p class="error" role="alert"><?=h($error)?></p><?php endif; ?><form method="post" class="login-form"><input type="hidden" name="csrf" value="<?=h($token)?>"><label for="username">Usuário</label><input id="username" name="username" autocomplete="username" maxlength="100" required autofocus><label for="password">Senha</label><input id="password" name="password" type="password" autocomplete="current-password" maxlength="72" required><button class="btn" type="submit" <?= $token===''?'disabled':'' ?>>Entrar</button></form><a class="back-link" href="../">Voltar ao questionário</a></main></body></html>
