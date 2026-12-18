<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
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
    $limits = [
        'Nome da noiva'=>180,'Nome do noivo'=>180,'Data do casamento'=>10,'Horário da cerimônia'=>5,
        'Local da cerimônia'=>255,'WhatsApp'=>60,'Tipo de cerimônia'=>100,'História do casal'=>4000,'Atmosfera'=>300,
        'Versículo ou mensagem'=>1500,'Entrada dos padrinhos'=>800,'Entrada do noivo'=>800,'Entrada das daminhas e pajens'=>800,
        'Entrada da noiva'=>800,'Entrada das alianças'=>800,'Momento de oração / bênção'=>800,'Assinaturas e cumprimentos'=>800,
        'Saída dos noivos'=>800,'Outras músicas'=>3000,'Formato musical'=>150,'Estrutura de som'=>100,
        'Cerimonialista'=>255,'Restrições musicais'=>3000,'Observações'=>4000
    ];
    $answers = [];
    foreach ($limits as $label => $max) {
        $value = $incoming[$label] ?? '';
        if (!is_string($value)) result(422,['error'=>'Resposta inválida: '.$label]);
        $value = trim($value);
        $length = function_exists('mb_strlen') ? mb_strlen($value,'UTF-8') : strlen($value);
        if ($length > $max) result(422,['error'=>'Resposta muito longa: '.$label]);
        if ($value !== '') $answers[$label] = $value;
    }
    foreach (['Nome da noiva','Nome do noivo','Data do casamento','Local da cerimônia'] as $required) {
        if (empty($answers[$required])) result(422,['error'=>'Preencha o campo: '.$required]);
    }
    $date = $answers['Data do casamento'];
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date || (int)$parsed->format('Y') < 1000) result(422,['error'=>'Informe uma data válida.']);
    $time = $answers['Horário da cerimônia'] ?? '';
    if ($time !== '' && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time)) result(422,['error'=>'Informe um horário válido.']);
    if (isset($answers['WhatsApp'])) {
        $phone = $answers['WhatsApp'];
        if (!preg_match('/^(?:[0-9]{10,11}|\([0-9]{2}\) [0-9]{4,5}-[0-9]{4})$/D', $phone)) {
            result(422,['error'=>'Informe um WhatsApp com DDD e 10 ou 11 dígitos.']);
        }
        $digits = preg_replace('/\D/', '', $phone);
        $answers['WhatsApp'] = '(' . substr($digits, 0, 2) . ') ' . substr($digits, 2, -4) . '-' . substr($digits, -4);
    }
    $sql = 'INSERT INTO questionnaire_responses (submission_key, bride, groom, wedding_date, venue, phone, answers) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)';
    $db = db(); $stmt=$db->prepare($sql);
    $stmt->execute([$key,$answers['Nome da noiva'],$answers['Nome do noivo'],$date,$answers['Local da cerimônia'],$answers['WhatsApp'] ?? null,json_encode($answers,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
    result(200,['ok'=>true,'id'=>(int)$db->lastInsertId()]);
} catch(Throwable $e) {
    safe_error($e); result(503,['error'=>'Não foi possível salvar agora. Suas respostas continuam na página. Tente novamente.']);
}
