<?php
declare(strict_types=1);

const ANSWER_LIMITS = [
    'Nome da noiva'=>180,'Nome do noivo'=>180,'Data do casamento'=>10,'Horário da cerimônia'=>5,
    'Local da cerimônia'=>255,'WhatsApp'=>60,'Tipo de cerimônia'=>100,'História do casal'=>4000,'Atmosfera'=>300,
    'Versículo ou mensagem'=>1500,'Entrada dos padrinhos'=>800,'Entrada do noivo'=>800,'Entrada das daminhas e pajens'=>800,
    'Entrada da noiva'=>800,'Entrada das alianças'=>800,'Momento de oração / bênção'=>800,'Assinaturas e cumprimentos'=>800,
    'Saída dos noivos'=>800,'Outras músicas'=>3000,'Formato musical'=>150,'Estrutura de som'=>100,
    'Cerimonialista'=>255,'Restrições musicais'=>3000,'Observações'=>4000
];
const REQUIRED_ANSWERS = ['Nome da noiva','Nome do noivo','Data do casamento','Local da cerimônia'];

function validate_answers(array $incoming): array {
    $answers = [];
    foreach (ANSWER_LIMITS as $label => $max) {
        $value = $incoming[$label] ?? '';
        if (!is_string($value)) throw new InvalidArgumentException('Resposta inválida: '.$label);
        $value = trim($value);
        $length = function_exists('mb_strlen') ? mb_strlen($value,'UTF-8') : strlen($value);
        if ($length > $max) throw new InvalidArgumentException('Resposta muito longa: '.$label);
        if ($value !== '') $answers[$label] = $value;
    }
    foreach (REQUIRED_ANSWERS as $label) {
        if (!isset($answers[$label])) throw new InvalidArgumentException('Preencha o campo: '.$label);
    }
    $date = $answers['Data do casamento'];
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date || (int)$parsed->format('Y') < 1000) throw new InvalidArgumentException('Informe uma data válida.');
    $time = $answers['Horário da cerimônia'] ?? '';
    if ($time !== '' && !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time)) throw new InvalidArgumentException('Informe um horário válido.');
    if (isset($answers['WhatsApp'])) {
        $phone = $answers['WhatsApp'];
        if (!preg_match('/^(?:[0-9]{10,11}|\([0-9]{2}\) [0-9]{4,5}-[0-9]{4})$/D', $phone)) {
            throw new InvalidArgumentException('Informe um WhatsApp com DDD e 10 ou 11 dígitos.');
        }
        $digits = preg_replace('/\D/', '', $phone);
        $answers['WhatsApp'] = '(' . substr($digits, 0, 2) . ') ' . substr($digits, 2, -4) . '-' . substr($digits, -4);
    }
    return $answers;
}
