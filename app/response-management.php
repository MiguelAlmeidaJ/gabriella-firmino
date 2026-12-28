<?php
declare(strict_types=1);
require_once __DIR__ . '/questionnaire.php';

const RESPONSE_STATUSES = [
    'new' => ['Novo', 'Acabou de chegar'],
    'pending' => ['Não Respondida', 'Foi lida, mas ainda não foi respondida'],
    'responded' => ['Respondida', 'Aguardando a resposta do casal'],
    'accepted' => ['Aceita', 'Os noivos aceitaram a proposta'],
    'declined' => ['Recusada', 'Os noivos não aceitaram a proposta'],
];

/** Returns a decimal string for MySQL DECIMAL(12,2), without floating-point arithmetic. */
function parse_event_value(mixed $raw): string {
    if (!is_string($raw)) throw new InvalidArgumentException('Informe o valor do evento.');
    $raw = trim($raw);
    // Accept either a plain decimal (1500.50) or Brazilian formatting (1.500,50).
    if (preg_match('/^(?:\d{1,10}|\d{1,3}(?:\.\d{3}){1,3})(?:,\d{1,2})?$/D', $raw)) {
        $raw = str_replace(',', '.', str_replace('.', '', $raw));
    }
    if (!preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/D', $raw, $m)) {
        throw new InvalidArgumentException('Informe um valor válido em reais (ex.: 1500,00).');
    }
    $whole = ltrim($m[1], '0') ?: '0';
    $cents = str_pad($m[2] ?? '', 2, '0');
    if ($whole === '0' && $cents === '00') throw new InvalidArgumentException('O valor do evento deve ser maior que zero.');
    return $whole.'.'.$cents;
}

function money_br(mixed $value): string {
    // Database amounts have two decimal places; format using strings.
    [$whole, $cents] = array_pad(explode('.', (string)($value ?? '0'), 2), 2, '00');
    return 'R$ '.preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole).','.str_pad($cents, 2, '0');
}

function response_find(PDO $db, int $id): ?array {
    $stmt = $db->prepare('SELECT * FROM questionnaire_responses WHERE id=?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function response_open(PDO $db, int $id): ?array {
    $stmt = $db->prepare("UPDATE questionnaire_responses SET status='pending', read_at=COALESCE(read_at,UTC_TIMESTAMP()) WHERE id=? AND status='new'");
    $stmt->execute([$id]);
    return response_find($db, $id);
}

function response_change_status(PDO $db, int $id, mixed $status, mixed $value): void {
    if (!is_string($status) || !isset(RESPONSE_STATUSES[$status])) throw new InvalidArgumentException('Selecione um status válido.');
    if ($status === 'accepted') {
        $value = parse_event_value($value);
        $stmt = $db->prepare("UPDATE questionnaire_responses SET status=?, event_value=?, read_at=COALESCE(read_at,UTC_TIMESTAMP()) WHERE id=?");
        $stmt->execute([$status, $value, $id]);
    } else {
        // Keep the last agreed amount if a status is changed by mistake; only accepted events count as contracted.
        $stmt = $db->prepare("UPDATE questionnaire_responses SET status=?, read_at=IF(?='new',NULL,COALESCE(read_at,UTC_TIMESTAMP())) WHERE id=?");
        $stmt->execute([$status, $status, $id]);
    }
}

function response_fields(array $response): array {
    $answers = json_decode($response['answers'], true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($answers)) throw new RuntimeException('Respostas inválidas.');
    // The indexed columns are authoritative for the couple's key details.
    return array_replace($answers, [
        'Nome da noiva'=>$response['bride'], 'Nome do noivo'=>$response['groom'],
        'Data do casamento'=>$response['wedding_date'], 'Local da cerimônia'=>$response['venue'],
        'WhatsApp'=>$response['phone'] ?? ''
    ]);
}

function response_edit(PDO $db, array $response, array $incoming): void {
    // Preserve unknown legacy answers and validate all fields currently used by the public form.
    $answers = array_diff_key(response_fields($response), ANSWER_LIMITS) + validate_answers($incoming);
    $stmt = $db->prepare('UPDATE questionnaire_responses SET bride=?, groom=?, wedding_date=?, venue=?, phone=?, answers=? WHERE id=?');
    $stmt->execute([$answers['Nome da noiva'], $answers['Nome do noivo'], $answers['Data do casamento'], $answers['Local da cerimônia'], $answers['WhatsApp'] ?? null, json_encode($answers, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE), $response['id']]);
}
