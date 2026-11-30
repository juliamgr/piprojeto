<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';require_admin();require __DIR__.'/../app/admin-layout.php';require __DIR__.'/../app/marketplace-admin.php';marketplace_admin_ready();
$q=is_string($_GET['q']??null)?substr(trim($_GET['q']),0,120):'';
$status=is_string($_GET['status']??null)?$_GET['status']:'';
$region=max(0,(int)($_GET['region']??0));$labels=marketplace_labels();if(!isset($labels[$status]))$status='';
$conditions=['1=1'];$params=[];
if($q!==''){$conditions[]='(p.name LIKE ? OR f.farm_name LIKE ? OR p.producer LIKE ?)';$params=array_merge($params,array_fill(0,3,'%'.$q.'%'));}
if($region){$conditions[]='r.id=?';$params[]=$region;}
$regions=query('SELECT id,name FROM agro_regions ORDER BY name')->fetchAll();
// Estados mutuamente exclusivos na mesma ordem de marketplace_status().
$case="CASE WHEN p.agro_moderation_status='arquivado' THEN 'arquivado' WHEN p.agro_profile_id IS NULL THEN 'sem_vinculo' WHEN p.agro_moderation_status='suspenso' THEN 'suspenso' WHEN f.verification_status IS NULL OR f.verification_status<>'aprovado' THEN 'loja_indisponivel' WHEN p.active=0 THEN 'oculto' WHEN p.expires_on<CURRENT_DATE THEN 'vencido' WHEN p.stock<=0 THEN 'sem_estoque' WHEN NOT EXISTS(SELECT 1 FROM agro_delivery_areas da WHERE da.profile_id=f.id) THEN 'sem_cobertura' ELSE 'publicado' END";
if($status!==''){$conditions[]="($case)=?";$params[]=$status;}
$base=marketplace_base_select().' WHERE '.implode(' AND ',$conditions);
$total=(int)query('SELECT COUNT(*) FROM ('.$base.') AS counted',$params)->fetchColumn();$pages=max(1,(int)ceil($total/25));$page=min($pages,max(1,(int)($_GET['page']??1)));$offset=($page-1)*25;
$rows=query($base." ORDER BY p.updated_at DESC,p.id DESC LIMIT 25 OFFSET $offset",$params)->fetchAll();
$counts=query('SELECT '.$case.' AS listing_state, COUNT(*) AS qty FROM products p LEFT JOIN agro_farmer_profiles f ON f.id=p.agro_profile_id GROUP BY listing_state')->fetchAll(PDO::FETCH_KEY_PAIR);
page_start('Marketplace','inventory'); ?>
<section class="mp-banner"><div><p class="mp-kicker">CENTRAL DE SUPERVISÃO</p><h2>Produtos de quem produz.</h2><p>Os agricultores administram seus anúncios. A equipe AgroLink supervisiona, suspende e orienta.</p></div><a class="mp-light" href="moderacao.php">Histórico de moderação ↗</a></section>
<div class="mp-summary"><?php foreach(['publicado','sem_vinculo','suspenso','arquivado'] as $key): ?><a class="mp-stat" href="inventory.php?status=<?= e($key) ?>"><small><?= e($labels[$key]) ?></small><strong><?= (int)($counts[$key]??0) ?></strong><span>Ver anúncios →</span></a><?php endforeach; ?></div>
<section class="panel mp-panel"><div class="section-heading"><div><h2>Todos os anúncios</h2><p class="muted"><?= $total ?> resultado(s) · preços e estoques são responsabilidade do agricultor</p></div></div>
<form class="mp-filters" method="get"><label>Buscar<input name="q" value="<?= e($q) ?>" placeholder="Produto ou propriedade"></label><label>Status<select name="status"><option value="">Todos</option><?php foreach($labels as $key=>$label): ?><option value="<?= e($key) ?>" <?= $key===$status?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label><label>Região de origem<select name="region"><option value="0">Todas</option><?php foreach($regions as $r): ?><option value="<?= (int)$r['id'] ?>" <?= $region===(int)$r['id']?'selected':'' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></label><button class="button button-primary">Filtrar</button><a href="inventory.php">Limpar</a></form>
<div class="table-wrap"><table class="mp-table"><thead><tr><th>Produto</th><th>Propriedade / origem</th><th>Preço / estoque</th><th>Situação</th><th></th></tr></thead><tbody><?php foreach($rows as $p): $state=marketplace_status($p); ?><tr><td><strong><?= e($p['name']) ?></strong><small><?= e($p['category']) ?> · #<?= (int)$p['id'] ?></small></td><td><?php if($p['agro_profile_id']): ?><a href="agricultor.php?id=<?= (int)$p['agro_profile_id'] ?>"><?= e($p['farm_name']) ?></a><small><?= e($p['city_name'].' · '.$p['region_name']) ?></small><?php else: ?><strong>Sem vínculo</strong><small><?= e($p['producer']) ?> (cadastro antigo)</small><?php endif; ?></td><td><?= brl($p['price_cents']) ?><small><?= (int)$p['stock'] ?> · <?= e($p['unit']) ?></small></td><td><span class="mp-state <?= e($state) ?>"><?= e($labels[$state]) ?></span></td><td><a class="button secondary" href="product.php?id=<?= (int)$p['id'] ?>">Analisar →</a></td></tr><?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="5">Nenhum anúncio corresponde aos filtros.</td></tr><?php endif; ?></tbody></table></div>
<div class="mp-pagination"><span>Página <?= $page ?> de <?= $pages ?></span><?php foreach([$page-1=>'Anterior',$page+1=>'Próxima'] as $n=>$text): if($n>=1&&$n<=$pages): ?><a href="?<?= e(http_build_query(['q'=>$q,'status'=>$status,'region'=>$region,'page'=>$n])) ?>"><?= e($text) ?></a><?php endif; endforeach; ?></div></section>
<?php page_end(); ?>
