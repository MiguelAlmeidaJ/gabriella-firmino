<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/response-management.php';

function expect_same(mixed $expected, mixed $actual): void {
    if ($actual !== $expected) throw new RuntimeException('Esperado '.var_export($expected,true).'; recebido '.var_export($actual,true));
}
function expect_invalid(callable $fn): void {
    try { $fn(); } catch (InvalidArgumentException) { return; }
    throw new RuntimeException('Entrada inválida foi aceita.');
}
foreach (['1500'=>'1500.00','1500,5'=>'1500.50','1.500,50'=>'1500.50','1500.50'=>'1500.50','0,01'=>'0.01','9.999.999.999,99'=>'9999999999.99'] as $input=>$expected) {
    expect_same($expected,parse_event_value((string)$input));
}
foreach (['','0','0,00','-1','1,234','1e3','10000000000','1.00,50','abc',null,[]] as $input) {
    expect_invalid(static fn()=>parse_event_value($input));
}
expect_same('R$ 1.500,50',money_br('1500.50'));
expect_same('R$ 0,00',money_br(null));
expect_same('R$ 9.999.999.999,99',money_br('9999999999.99'));

$base=['Nome da noiva'=>'Pessoa A','Nome do noivo'=>'Pessoa B','Data do casamento'=>'2027-07-17','Local da cerimônia'=>'Local','WhatsApp'=>'21912345678','Horário da cerimônia'=>'15:30','Observações'=>''];
$answers=validate_answers($base);
expect_same('(21) 91234-5678',$answers['WhatsApp']);
expect_same(false,isset($answers['Observações']));
expect_invalid(static fn()=>validate_answers(array_replace($base,['Data do casamento'=>'2027-02-30'])));
expect_invalid(static fn()=>validate_answers(array_replace($base,['Horário da cerimônia'=>'25:00'])));
expect_invalid(static fn()=>validate_answers(array_replace($base,['WhatsApp'=>'123'])));
expect_invalid(static fn()=>validate_answers(array_replace($base,['Nome da noiva'=>''])));
$fields=response_fields(['answers'=>json_encode(['Nome da noiva'=>'Antigo','Campo legado'=>'Preservado']), 'bride'=>'Atual','groom'=>'Pessoa B','wedding_date'=>'2027-07-17','venue'=>'Local','phone'=>null]);
expect_same('Atual',$fields['Nome da noiva']);
expect_same('Preservado',$fields['Campo legado']);
expect_same(['new','pending','responded','accepted','declined'],array_keys(RESPONSE_STATUSES));
echo "Testes de validação aprovados.\n";
