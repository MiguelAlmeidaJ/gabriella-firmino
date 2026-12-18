<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
browser_headers();
try { require_admin(); } catch (Throwable $e) { safe_error($e); http_response_code(503); exit('Painel temporariamente indisponível.'); }
$error=''; $rows=[]; $detail=null; $total=0; $unread=0; $upcoming=0; $matched=0;
$q=is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']),0,160) : '';
$filter=is_string($_GET['status'] ?? null) && in_array($_GET['status'],['new','read'],true) ? $_GET['status'] : '';
$id=filter_var($_GET['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$page=max(1,min(100000,(int)($_GET['page'] ?? 1))); $pageSize=20;
try {
    $db=db();
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if (!valid_csrf($_POST['csrf'] ?? null)) { http_response_code(403); exit('Solicitação inválida.'); }
        $rid=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $action=$_POST['action'] ?? '';
        if (!$rid || !in_array($action,['read','unread'],true)) { http_response_code(400); exit('Solicitação inválida.'); }
        $stmt=$db->prepare($action==='read'?'UPDATE questionnaire_responses SET read_at=UTC_TIMESTAMP() WHERE id=?':'UPDATE questionnaire_responses SET read_at=NULL WHERE id=?');
        $stmt->execute([$rid]); header('Location: index.php?id='.$rid); exit;
    }
    $stmt=$db->prepare("SELECT COUNT(*) AS total, SUM(read_at IS NULL) AS unread, SUM(wedding_date >= ?) AS upcoming FROM questionnaire_responses");
    $stmt->execute([date('Y-m-d')]); $stats=$stmt->fetch();
    $total=(int)$stats['total']; $unread=(int)$stats['unread']; $upcoming=(int)$stats['upcoming'];
    if ($id) {
        $stmt=$db->prepare('SELECT * FROM questionnaire_responses WHERE id=?'); $stmt->execute([$id]); $detail=$stmt->fetch();
        if (!$detail) { http_response_code(404); $error='Questionário não encontrado.'; }
    }
    $where=[];$args=[];
    if ($q!=='') { $where[]='(bride LIKE ? OR groom LIKE ? OR venue LIKE ?)';$term='%'.$q.'%';$args=[$term,$term,$term]; }
    if ($filter==='new') $where[]='read_at IS NULL';
    if ($filter==='read') $where[]='read_at IS NOT NULL';
    $clause=$where?' WHERE '.implode(' AND ',$where):'';
    $stmt=$db->prepare('SELECT COUNT(*) FROM questionnaire_responses'.$clause);$stmt->execute($args);$matched=(int)$stmt->fetchColumn();
    $offset=($page-1)*$pageSize;
    $stmt=$db->prepare('SELECT id,bride,groom,wedding_date,venue,read_at,created_at FROM questionnaire_responses'.$clause.' ORDER BY created_at DESC,id DESC LIMIT '.$pageSize.' OFFSET '.$offset);$stmt->execute($args);$rows=$stmt->fetchAll();
} catch(Throwable $e) { safe_error($e); $error='Não foi possível consultar as respostas. Verifique a conexão com o banco.'; }
function page_url(int $p): string { global $q,$filter;return 'index.php?'.http_build_query(['q'=>$q,'status'=>$filter,'page'=>$p]); }
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Painel | Gabriella Firmino</title><link rel="stylesheet" href="style.css"></head><body><header class="top"><a class="brand" href="index.php">Gabriella Firmino<small>PAINEL ADMINISTRATIVO</small></a><div class="top-actions"><a href="../" class="btn ghost">Questionário público</a><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button class="btn ghost" type="submit">Sair</button></form></div></header>
<main class="container"><?php if($error): ?><p class="error" role="alert"><?=h($error)?></p><?php endif; ?>
<?php if($detail): ?>
<a href="index.php" class="back-link">← Todas as respostas</a><div class="section-head"><div><p class="overline">QUESTIONÁRIO #<?=h($detail['id'])?></p><h1><?=h($detail['bride'])?> &amp; <?=h($detail['groom'])?></h1><p class="sub">Recebido em <?=h(date_time_br($detail['created_at']))?></p></div><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="id" value="<?=h($detail['id'])?>"><button class="btn" name="action" value="<?=$detail['read_at']?'unread':'read'?>"><?=$detail['read_at']?'Marcar como não lido':'Marcar como lido'?></button></form></div>
<div class="detail-card"><div class="detail-meta"><div><small>Data do casamento</small><strong><?=h(date_br($detail['wedding_date']))?></strong></div><div><small>Local</small><strong><?=h($detail['venue'])?></strong></div><div><small>WhatsApp</small><strong><?=h($detail['phone'] ?: 'Não informado')?></strong></div></div><h2>Respostas completas</h2><dl class="answer-grid"><?php foreach(json_decode($detail['answers'],true) ?: [] as $label=>$value): ?><div><dt><?=h($label)?></dt><dd><?=h($label==='Data do casamento'?date_br($value):$value)?></dd></div><?php endforeach; ?></dl></div>
<?php else: ?>
<div class="section-head"><div><p class="overline">VISÃO GERAL</p><h1>Olá, Gabriella!</h1><p class="sub">Acompanhe as respostas dos casais e prepare suas apresentações.</p></div></div>
<div class="stats"><article><small>Total de questionários</small><strong><?=h($total)?></strong></article><article><small>Novas respostas</small><strong><?=h($unread)?></strong></article><article><small>Próximos casamentos</small><strong><?=h($upcoming)?></strong></article></div>
<section class="list-card"><div class="section-head"><h2>Questionários recebidos</h2><span class="sub"><?=h($matched)?> resultado(s)</span></div><form class="filters" method="get"><input name="q" value="<?=h($q)?>" placeholder="Buscar por nome ou local" aria-label="Buscar por nome ou local"><select name="status" aria-label="Status"><option value="">Todos os status</option><option value="new" <?=$filter==='new'?'selected':''?>>Não lidos</option><option value="read" <?=$filter==='read'?'selected':''?>>Lidos</option></select><button class="btn" type="submit">Filtrar</button><?php if($q!==''||$filter!==''): ?><a href="index.php" class="btn ghost">Limpar</a><?php endif; ?></form>
<?php if(!$rows): ?><div class="empty"><h3>Nenhum questionário encontrado</h3><p><?=$q||$filter?'Tente alterar os filtros.':'Assim que uma noiva enviar o formulário, as respostas aparecerão aqui.'?></p><a class="btn ghost" href="../">Abrir questionário</a></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Casal</th><th>Casamento</th><th>Local</th><th>Status</th><th>Recebido</th><th></th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><strong><?=h($row['bride'])?></strong><small>&amp; <?=h($row['groom'])?></small></td><td><?=h(date_br($row['wedding_date']))?></td><td><?=h($row['venue'])?></td><td><span class="badge <?=$row['read_at']?'read':'new'?>"><?=$row['read_at']?'Lido':'Novo'?></span></td><td><?=h(date_time_br($row['created_at']))?></td><td><a class="btn ghost" href="index.php?id=<?=h($row['id'])?>">Abrir</a></td></tr><?php endforeach;?></tbody></table></div><?php endif; ?>
<?php if($matched>$pageSize): ?><nav class="pagination"><?php if($page>1): ?><a href="<?=h(page_url($page-1))?>" class="btn ghost">Anterior</a><?php endif; ?><span>Página <?=h($page)?> de <?=h((int)ceil($matched/$pageSize))?></span><?php if($page*$pageSize<$matched): ?><a href="<?=h(page_url($page+1))?>" class="btn ghost">Próxima</a><?php endif; ?></nav><?php endif; ?></section><?php endif; ?></main></body></html>
