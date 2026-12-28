<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/response-management.php';
browser_headers();
try { require_admin(); } catch (Throwable $e) { safe_error($e); http_response_code(503); exit('Painel temporariamente indisponível.'); }

$error=''; $rows=[]; $detail=null; $fields=[]; $total=0; $unread=0; $upcoming=0; $accepted=0; $contracted='0.00'; $matched=0;
$flash=$_SESSION['admin_flash'] ?? ''; unset($_SESSION['admin_flash']);
$q=is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']),0,160) : '';
$filter=is_string($_GET['status'] ?? null) && isset(RESPONSE_STATUSES[$_GET['status']]) ? $_GET['status'] : '';
$id=filter_var($_GET['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$edit=isset($_GET['edit']) && $_GET['edit']==='1' && $id;
$page=max(1,min(100000,(int)($_GET['page'] ?? 1))); $pageSize=20;
$failedEdit=null;

function page_url(int $p): string {
    global $q,$filter;
    return './?'.http_build_query(array_filter(['q'=>$q,'status'=>$filter,'page'=>$p], static fn($v)=>$v!==''));
}
function detail_url(int $rid, bool $editing=false): string {
    return './?id='.$rid.($editing?'&edit=1':'');
}
function status_button(array $r): void {
    $status=$r['status'];
    ?>
    <button type="button" class="badge status-button <?=h($status)?>"
        data-status-trigger data-id="<?=h($r['id'])?>" data-status="<?=h($status)?>"
        data-value="<?=h($r['event_value'] ?? '')?>" data-couple="<?=h($r['bride'].' & '.$r['groom'])?>"
        title="<?=h(RESPONSE_STATUSES[$status][1])?>" aria-label="Alterar status: <?=h(RESPONSE_STATUSES[$status][0])?>" aria-haspopup="dialog">
        <?=h(RESPONSE_STATUSES[$status][0])?> <span aria-hidden="true">⌄</span>
    </button>
    <?php
}
function delete_button(array $r): void {
    ?>
    <button type="button" class="btn danger-ghost" data-delete-trigger data-id="<?=h($r['id'])?>"
        data-couple="<?=h($r['bride'].' & '.$r['groom'])?>" aria-haspopup="dialog">Excluir</button>
    <?php
}
function flash_redirect(string $message, string $url): never {
    $_SESSION['admin_flash']=$message;
    header('Location: '.$url,true,303);
    exit;
}

try {
    $db=db();
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if (!valid_csrf($_POST['csrf'] ?? null)) { http_response_code(403); exit('Solicitação inválida.'); }
        $rid=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $action=$_POST['action'] ?? '';
        if (!$rid || !in_array($action,['status','edit','delete'],true)) { http_response_code(400); exit('Solicitação inválida.'); }
        $record=response_find($db,$rid);
        if (!$record) { http_response_code(404); throw new InvalidArgumentException('Questionário não encontrado.'); }
        if ($action==='status') {
            response_change_status($db,$rid,$_POST['status'] ?? null,$_POST['event_value'] ?? null);
            $to=$id && $_POST['status']!=='new' ? detail_url($rid) : page_url($page);
            flash_redirect('Status atualizado com sucesso.',$to);
        }
        if ($action==='delete') {
            if (($_POST['confirm_delete'] ?? '')!=='yes') throw new InvalidArgumentException('Confirme a exclusão antes de continuar.');
            $stmt=$db->prepare('DELETE FROM questionnaire_responses WHERE id=?');
            $stmt->execute([$rid]);
            flash_redirect('Questionário excluído.',page_url(1));
        }
        if ($action==='edit') {
            $incoming=$_POST['answers'] ?? null;
            if (!is_array($incoming)) throw new InvalidArgumentException('Respostas inválidas.');
            try {
                response_edit($db,$record,$incoming);
            } catch (InvalidArgumentException $e) {
                $failedEdit=$incoming; $id=$rid; $edit=true;
                throw $e;
            }
            flash_redirect('Informações do casal atualizadas com sucesso.',detail_url($rid));
        }
    }
} catch (InvalidArgumentException $e) {
    if (http_response_code()!==404) http_response_code(422);
    $error=$e->getMessage();
} catch (Throwable $e) {
    safe_error($e); $error='Não foi possível salvar a alteração. Verifique a conexão e a atualização do banco.';
}

try {
    $db=db();
    $stmt=$db->prepare("SELECT COUNT(*) AS total, SUM(status='new') AS unread, SUM(wedding_date >= ? AND status<>'declined') AS upcoming, SUM(status='accepted') AS accepted, COALESCE(SUM(CASE WHEN status='accepted' THEN event_value ELSE 0 END),0.00) AS contracted FROM questionnaire_responses");
    $stmt->execute([date('Y-m-d')]); $stats=$stmt->fetch();
    $total=(int)$stats['total']; $unread=(int)$stats['unread']; $upcoming=(int)$stats['upcoming'];
    $accepted=(int)$stats['accepted']; $contracted=(string)$stats['contracted'];
    if ($id) {
        $detail=$_SERVER['REQUEST_METHOD']==='GET' ? response_open($db,$id) : response_find($db,$id);
        if (!$detail) { http_response_code(404); $error='Questionário não encontrado.'; }
        else {
            $fields=response_fields($detail);
            if ($failedEdit!==null) {
                foreach (ANSWER_LIMITS as $label=>$max) {
                    if (is_string($failedEdit[$label] ?? null)) $fields[$label]=$failedEdit[$label];
                }
            }
        }
    }
    $where=[]; $args=[];
    if ($q!=='') { $where[]='(bride LIKE ? OR groom LIKE ? OR venue LIKE ?)'; $term='%'.$q.'%'; $args=[$term,$term,$term]; }
    if ($filter!=='') { $where[]='status=?'; $args[]=$filter; }
    $clause=$where?' WHERE '.implode(' AND ',$where):'';
    $stmt=$db->prepare('SELECT COUNT(*) FROM questionnaire_responses'.$clause); $stmt->execute($args); $matched=(int)$stmt->fetchColumn();
    $page=min($page,max(1,(int)ceil($matched/$pageSize)));
    $offset=($page-1)*$pageSize;
    $stmt=$db->prepare('SELECT id,bride,groom,wedding_date,venue,status,event_value,created_at FROM questionnaire_responses'.$clause.' ORDER BY created_at DESC,id DESC LIMIT '.$pageSize.' OFFSET '.$offset);
    $stmt->execute($args); $rows=$stmt->fetchAll();
} catch(Throwable $e) {
    safe_error($e); $error='Não foi possível consultar as respostas. Verifique se a migração do banco foi executada.';
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Painel | Gabriella Firmino</title>
    <link rel="stylesheet" href="style.css?v=2">
    <script src="workflow.js?v=1" defer></script>
</head>
<body>
<header class="top">
    <a class="brand" href="./">Gabriella Firmino<small>PAINEL ADMINISTRATIVO</small></a>
    <div class="top-actions"><a href="../" class="btn ghost">Questionário público</a>
    <form method="post" action="logout"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><button class="btn ghost" type="submit">Sair</button></form></div>
</header>
<main class="container">
    <?php if($error): ?><p class="error" role="alert"><?=h($error)?></p><?php endif; ?>
    <?php if($flash): ?><p class="notice" role="status"><?=h($flash)?></p><?php endif; ?>
    <?php if($detail): ?>
        <a href="./" class="back-link">← Todas as respostas</a>
        <div class="section-head detail-head">
            <div>
                <p class="overline">QUESTIONÁRIO #<?=h($detail['id'])?></p>
                <h1><?=h($detail['bride'])?> &amp; <?=h($detail['groom'])?></h1>
                <p class="sub">Recebido em <?=h(date_time_br($detail['created_at']))?></p>
            </div>
            <?php if(!$edit): ?>
                <div class="row-actions"><?php status_button($detail); ?><a class="btn ghost" href="<?=h(detail_url((int)$detail['id'],true))?>">Editar</a><?php delete_button($detail); ?></div>
            <?php endif; ?>
        </div>
        <?php if($edit): ?>
            <section class="detail-card">
                <h2>Editar informações e respostas</h2>
                <p class="sub">As alterações serão salvas no questionário existente.</p>
                <form method="post" class="edit-form">
                    <input type="hidden" name="csrf" value="<?=h(csrf())?>">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?=h($detail['id'])?>">
                    <div class="edit-grid">
                    <?php foreach(ANSWER_LIMITS as $label=>$max):
                        $required=in_array($label,REQUIRED_ANSWERS,true);
                        $type=match($label){'Data do casamento'=>'date','Horário da cerimônia'=>'time','WhatsApp'=>'tel',default=>'text'};
                        $value=$fields[$label] ?? '';
                    ?>
                        <label class="edit-field <?=$max>=300?'wide':''?>">
                            <span><?=h($label)?><?=$required?' *':''?></span>
                            <?php if($max>=300): ?>
                                <textarea name="answers[<?=h($label)?>]" maxlength="<?=$max?>" rows="3"><?=h($value)?></textarea>
                            <?php else: ?>
                                <input type="<?=$type?>" name="answers[<?=h($label)?>]" value="<?=h($value)?>" maxlength="<?=$max?>" <?=$required?'required':''?> <?=$type==='tel'?'inputmode="tel" autocomplete="tel-national"':''?>>
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                    </div>
                    <div class="form-actions"><a class="btn ghost" href="<?=h(detail_url((int)$detail['id']))?>">Cancelar</a><button class="btn" type="submit">Salvar alterações</button></div>
                </form>
            </section>
        <?php else: ?>
            <div class="detail-card">
                <div class="detail-meta">
                    <div><small>Data do casamento</small><strong><?=h(date_br($detail['wedding_date']))?></strong></div>
                    <div><small>Local</small><strong><?=h($detail['venue'])?></strong></div>
                    <div><small>WhatsApp</small><strong><?=h($detail['phone'] ?: 'Não informado')?></strong></div>
                    <?php if($detail['status']==='accepted' && $detail['event_value']!==null): ?>
                        <div><small>Valor do evento</small><strong><?=h(money_br($detail['event_value']))?></strong></div>
                    <?php endif; ?>
                </div>
                <h2>Respostas completas</h2>
                <dl class="answer-grid">
                    <?php foreach($fields as $label=>$value): if($value==='') continue; ?>
                        <div><dt><?=h($label)?></dt><dd><?=h($label==='Data do casamento'?date_br((string)$value):$value)?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="section-head"><div><p class="overline">VISÃO GERAL</p><h1>Olá, Gabriella!</h1><p class="sub">Acompanhe os casais, envie propostas e organize os próximos eventos.</p></div></div>
        <div class="stats workflow-stats">
            <article><small>Total de questionários</small><strong><?=h($total)?></strong></article>
            <article><small>Novas respostas</small><strong><?=h($unread)?></strong></article>
            <article><small>Próximos casamentos</small><strong><?=h($upcoming)?></strong></article>
            <article><small>Valor contratado</small><strong class="money-total"><?=h(money_br($contracted))?></strong><span class="stat-note"><?=h($accepted)?> proposta(s) aceita(s)</span></article>
        </div>
        <section class="list-card">
            <div class="section-head"><h2>Questionários recebidos</h2><span class="sub"><?=h($matched)?> resultado(s)</span></div>
            <form class="filters" method="get">
                <input name="q" value="<?=h($q)?>" placeholder="Buscar por nome ou local" aria-label="Buscar por nome ou local">
                <select name="status" aria-label="Status"><option value="">Todos os status</option>
                    <?php foreach(RESPONSE_STATUSES as $key=>$meta): ?><option value="<?=h($key)?>" <?=$filter===$key?'selected':''?>><?=h($meta[0])?></option><?php endforeach; ?>
                </select>
                <button class="btn" type="submit">Filtrar</button>
                <?php if($q!==''||$filter!==''): ?><a href="./" class="btn ghost">Limpar</a><?php endif; ?>
            </form>
            <?php if(!$rows): ?>
                <div class="empty"><h3>Nenhum questionário encontrado</h3><p><?=$q||$filter?'Tente alterar os filtros.':'Assim que uma noiva enviar o formulário, as respostas aparecerão aqui.'?></p><a class="btn ghost" href="<?=$q||$filter?'./':'../'?>"><?=$q||$filter?'Limpar filtros':'Abrir questionário'?></a></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="responses-table">
                        <thead><tr><th>Casal</th><th>Casamento</th><th>Local</th><th>Status / Valor</th><th>Recebido</th><th>Ações</th></tr></thead>
                        <tbody>
                        <?php foreach($rows as $row): ?>
                            <tr>
                                <td data-label="Casal"><strong><?=h($row['bride'])?></strong><small>&amp; <?=h($row['groom'])?></small></td>
                                <td data-label="Casamento"><?=h(date_br($row['wedding_date']))?></td>
                                <td data-label="Local"><?=h($row['venue'])?></td>
                                <td data-label="Status"><?php status_button($row); ?><?php if($row['status']==='accepted' && $row['event_value']!==null): ?><small class="event-amount"><?=h(money_br($row['event_value']))?></small><?php endif; ?></td>
                                <td data-label="Recebido"><?=h(date_time_br($row['created_at']))?></td>
                                <td class="row-actions-cell"><div class="row-actions"><a class="btn ghost" href="<?=h(detail_url((int)$row['id']))?>">Abrir</a><a class="btn ghost" href="<?=h(detail_url((int)$row['id'],true))?>">Editar</a><?php delete_button($row); ?></div></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php if($matched>$pageSize): ?>
                <nav class="pagination" aria-label="Paginação">
                    <?php if($page>1): ?><a href="<?=h(page_url($page-1))?>" class="btn ghost">Anterior</a><?php endif; ?>
                    <span>Página <?=h($page)?> de <?=h((int)ceil($matched/$pageSize))?></span>
                    <?php if($page*$pageSize<$matched): ?><a href="<?=h(page_url($page+1))?>" class="btn ghost">Próxima</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<dialog id="status-dialog" aria-labelledby="status-title" class="workflow-dialog">
    <form method="post" id="status-form">
        <input type="hidden" name="csrf" value="<?=h(csrf())?>">
        <input type="hidden" name="action" value="status">
        <input type="hidden" name="id" value="">
        <h2 id="status-title">Alterar status</h2>
        <p class="sub dialog-couple"></p>
        <label for="status-choice">Status da proposta</label>
        <select id="status-choice" name="status" required>
            <?php foreach(RESPONSE_STATUSES as $key=>$meta): ?><option value="<?=h($key)?>" data-description="<?=h($meta[1])?>"><?=h($meta[0])?></option><?php endforeach; ?>
        </select>
        <p id="status-description" class="field-hint"></p>
        <div id="event-field" hidden>
            <label for="event-value">Valor do evento (R$)</label>
            <input id="event-value" name="event_value" type="text" inputmode="decimal" maxlength="20" placeholder="Ex.: 1.500,00" disabled>
            <p class="field-hint">Informe o valor total da proposta aceita.</p>
        </div>
        <div class="form-actions"><button type="button" class="btn ghost" data-close-dialog>Cancelar</button><button type="submit" class="btn">Salvar status</button></div>
    </form>
</dialog>
<dialog id="delete-dialog" aria-labelledby="delete-title" class="workflow-dialog">
    <form method="post" id="delete-form">
        <input type="hidden" name="csrf" value="<?=h(csrf())?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="">
        <input type="hidden" name="confirm_delete" value="yes">
        <h2 id="delete-title">Excluir questionário?</h2>
        <p class="sub dialog-couple"></p>
        <p>As informações e respostas deste casal serão excluídas permanentemente. Esta ação não pode ser desfeita.</p>
        <div class="form-actions"><button type="button" class="btn ghost" data-close-dialog autofocus>Cancelar</button><button type="submit" class="btn danger">Excluir definitivamente</button></div>
    </form>
</dialog>
</body>
</html>
