<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
require_admin();
require __DIR__.'/../app/agricultores.php';
require __DIR__.'/../app/admin-layout.php';
$id=max(0,(int)($_GET['id']??0));
$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
    try { csrf_check(); agro_review($id,field($_POST,'decision',5,20),field($_POST+['note'=>''],'note',0,1000),(int)$_SESSION['admin_id']); flash('Decisão registrada com sucesso.');redirect('agricultor.php?id='.$id); }
    catch(DomainException $e) {$error=$e->getMessage();}
    catch(Throwable $e) {error_log((string)$e);$error='Falha na análise. Confira o banco.';}
}
$f=query('SELECT f.*,c.name AS city,r.name AS region,u.name AS owner,u.email,u.phone FROM agro_farmer_profiles f JOIN agro_cities c ON c.ibge_code=f.city_ibge JOIN agro_regions r ON r.id=c.region_id JOIN users u ON u.id=f.user_id WHERE f.id=?',[$id])->fetch();
if(!$f){http_response_code(404);exit('Filiação não encontrada.');}
$areas=query('SELECT c.name FROM agro_delivery_areas a JOIN agro_cities c ON c.ibge_code=a.city_ibge WHERE a.profile_id=? ORDER BY c.name',[$id])->fetchAll(PDO::FETCH_COLUMN);
$history=query('SELECT h.*,a.name AS reviewer FROM agro_verification_history h JOIN admins a ON a.id=h.admin_id WHERE h.profile_id=? ORDER BY h.id DESC',[$id])->fetchAll();
page_start('Revisão de filiação','agricultores'); ?>
<p><a href="agricultores.php">← Voltar para fila</a></p>
<?php if($error): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>
<section class="panel"><p class="eyebrow">FILIAÇÃO AGROLINK</p><h2><?= e($f['farm_name']) ?></h2><strong><?= e(agro_status_label($f['verification_status'])) ?></strong><p><a href="inventory.php?q=<?= rawurlencode($f['farm_name']) ?>">Ver anúncios no marketplace →</a></p><dl class="details"><dt>Responsável</dt><dd><?= e($f['owner']) ?> (<?= e($f['public_name']) ?>)</dd><dt>E-mail</dt><dd><?= e($f['email']) ?></dd><dt>Telefone</dt><dd><?= e($f['phone']) ?></dd><dt>Município / região</dt><dd><?= e($f['city'].' / '.$f['region']) ?></dd><dt>Bairro/localidade</dt><dd><?= e($f['neighborhood']) ?></dd><dt>Atendimento</dt><dd><?= e($f['delivery_mode']) ?></dd><dt>Municípios atendidos</dt><dd><?= e(implode(', ',$areas)) ?></dd><dt>Tipo de documento informado</dt><dd><?= e($f['document_type']) ?></dd><dt>Identificador (privado)</dt><dd><?= e($f['document_reference']?:'Não informado') ?></dd><dt>Declaração familiar</dt><dd><?= $f['family_declaration']?'Sim':'Não' ?></dd><dt>Descrição</dt><dd><?= nl2br(e($f['bio'])) ?></dd><dt>Última revisão</dt><dd><?= e($f['review_notes']?:'—') ?></dd></dl></section>
<section class="panel"><h2>Decisão da equipe</h2><p>Confirme a identidade e a documentação pelos procedimentos internos antes da aprovação. Nunca aprove automaticamente por coincidência de nome com a base pública PEAF.</p><form method="post"><?php csrf_field(); ?><label>Decisão<select name="decision" required><option value="aprovado">Aprovar — liberar loja</option><option value="recusado">Solicitar correção / recusar</option><option value="suspenso">Suspender</option><option value="pendente">Retornar à análise</option></select></label><label>Observações para o agricultor<textarea name="note" rows="4" maxlength="1000" placeholder="Obrigatório para recusar ou suspender"></textarea></label><button class="button" type="submit">Registrar decisão</button></form></section>
<section class="panel"><h2>Histórico de verificação</h2><?php foreach($history as $h): ?><p><?= e($h['created_at']) ?> · <?= e($h['reviewer']) ?>: <?= e($h['old_status']) ?> → <?= e($h['new_status']) ?><br><?= e($h['note']) ?></p><?php endforeach; ?><?php if(!$history): ?><p>Nenhuma revisão registrada.</p><?php endif; ?></section>
<?php page_end(); ?>
