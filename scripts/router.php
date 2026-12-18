<?php
declare(strict_types=1);
// Roteador exclusivo para o servidor de desenvolvimento php -S.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$routes = [
    '/enviar' => 'submit.php',
    '/admin/login' => 'admin/login.php',
    '/admin/logout' => 'admin/logout.php',
];
if (isset($routes[$path])) {
    require __DIR__ . '/../public/' . $routes[$path];
    return true;
}
return false;
