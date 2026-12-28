<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/questionnaire.php';
browser_headers();
header('Content-Type: application/json; charset=utf-8');
function result(int $status, array $body): never {
    http_response_code($status); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); result(405,['error'=>'Método não permitido.']); }
try {
    start_session();
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 64000) result(413,['error'=>'As respostas são muito extensas.']);
    $raw = file_get_contents('php://input', false, null, 0, 64001);
    if ($raw === false || strlen($raw) > 64000) result(413,['error'=>'As respostas são muito extensas.']);
    $data = json_decode($raw, true);
    if (!is_array($data) || !valid_csrf($data['csrf'] ?? null)) result(403,['error'=>'Sessão expirada. Atualize a página e tente novamente.']);
    $key = $data['submission_key'] ?? '';
    if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/D',$key) || !isset($_SESSION['form_keys'][$key])) result(403,['error'=>'Formulário inválido. Atualize a página.']);
    if (($data['consent'] ?? false) !== true) result(422,['error'=>'Confirme a autorização para compartilhar as respostas.']);
    $incoming = $data['answers'] ?? [];
    if (!is_array($incoming)) result(422,['error'=>'Respostas inválidas.']);
    try { $answers = validate_answers($incoming); }
    catch (InvalidArgumentException $e) { result(422,['error'=>$e->getMessage()]); }
    $date = $answers['Data do casamento'];
    $sql = 'INSERT INTO questionnaire_responses (submission_key, bride, groom, wedding_date, venue, phone, answers) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)';
    $db = db(); $stmt=$db->prepare($sql);
    $stmt->execute([$key,$answers['Nome da noiva'],$answers['Nome do noivo'],$date,$answers['Local da cerimônia'],$answers['WhatsApp'] ?? null,json_encode($answers,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
    result(200,['ok'=>true,'id'=>(int)$db->lastInsertId()]);
} catch(Throwable $e) {
    safe_error($e); result(503,['error'=>'Não foi possível salvar agora. Suas respostas continuam na página. Tente novamente.']);
}
