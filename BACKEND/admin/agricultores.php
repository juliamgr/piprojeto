<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
require_admin();
require __DIR__.'/../app/agricultores.php';
require __DIR__.'/../app/admin-layout.php';
$status=is_string($_GET['status']??null)?$_GET['status']:'';
if(!in_array($status,['','pendente','aprovado','recusado','suspenso'],true))$status='';
$rows=query("SELECT f.id,f.farm_name,f.public_name,f.verification_status,f.created_at,c.name AS city,u.name AS owner,u.email FROM agro_farmer_profiles f JOIN users u ON u.id=f.user_id JOIN agro_cities c ON c.ibge_code=f.city_ibge WHERE (?='' OR f.verification_status=?) ORDER BY (f.verification_status='pendente') DESC,f.created_at DESC LIMIT 150",[$status,$status])->fetchAll();
$pending=(int)query('SELECT COUNT(*) FROM agro_farmer_profiles WHERE verification_status=?',['pendente'])->fetchColumn();
page_start('Agricultores e filiações','agricultores'); ?>
<section class="panel"><h2>Verificação AgroLink</h2><p>Analise a solicitação e, se necessário, confira documentos e informações do agricultor por canais adequados. Aprovar uma filiação libera a publicação de produtos. Esta verificação não equivale a certificado orgânico ou licença sanitária.</p><strong><?= $pending ?> solicitações aguardando análise</strong><p><a href="?status=pendente">Abrir fila de verificações →</a></p></section>
<form method="get" class="panel"><label>Filtrar status<select name="status"><?php foreach([''=>'Todos','pendente'=>'Pendentes','aprovado'=>'Aprovados','recusado'=>'Recusados','suspenso'=>'Suspensos'] as $v=>$name): ?><option value="<?= e($v) ?>" <?= $status===$v?'selected':'' ?>><?= e($name) ?></option><?php endforeach; ?></select></label><button class="button">Filtrar</button></form>
<section class="panel" style="overflow:auto"><table style="width:100%"><thead><tr><th>Propriedade</th><th>Responsável</th><th>Município</th><th>Status</th><th>Cadastro</th><th></th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['farm_name']) ?></td><td><?= e($r['owner']) ?><br><small><?= e($r['email']) ?></small></td><td><?= e($r['city']) ?></td><td><?= e(agro_status_label($r['verification_status'])) ?></td><td><?= e($r['created_at']) ?></td><td><a class="button secondary" href="agricultor.php?id=<?= (int)$r['id'] ?>">Avaliar</a></td></tr><?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="6">Nenhum cadastro encontrado.</td></tr><?php endif; ?></tbody></table></section>
<?php page_end(); ?>
