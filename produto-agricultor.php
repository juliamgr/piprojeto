<?php
declare(strict_types=1);
require __DIR__.'/BACKEND/app/agro-entry.php';
$user=agro_user_or_redirect(); $profile=agro_profile_for((int)$user['id']);
if (!$profile || $profile['verification_status']!=='aprovado') { $_SESSION['agro_flash']='Solicite a verificação da sua propriedade antes de anunciar.'; redirect('agricultor.php'); }
$id=max(0,(int)($_GET['id']??0)); $error='';
$p=$id?query('SELECT * FROM products WHERE id=? AND agro_profile_id=?',[$id,$profile['id']])->fetch():null;
if($id && !$p){http_response_code(404);exit('Produto não encontrado nesta loja.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
    try {csrf_check(); $id=agro_save_product($profile,$_POST,$id,$_FILES['photo']??null); $_SESSION['agro_flash']='Produto salvo. A disponibilidade depende da moderação, ativação, estoque, validade e cobertura.';redirect('agricultor.php');}
    catch(DomainException $e){$error=$e->getMessage();}
    catch(Throwable $e){error_log((string)$e);$error='Falha ao salvar produto. Confira a configuração do banco e as permissões da pasta de imagens.';}
}
$data=$_SERVER['REQUEST_METHOD']==='POST'?$_POST:($p??[]);
$price=$_SERVER['REQUEST_METHOD']==='POST'?($data['price']??''):($p?number_format($p['price_cents']/100,2,',',''):'');
agro_head($id?'Editar produto':'Novo produto',$profile);
if($p && $p['agro_moderation_status']==='suspenso'): ?><div class="agro-alert error">Anúncio suspenso pela equipe AgroLink. Você pode corrigir os dados, mas somente a administração pode liberar novamente.<?php $reason=query("SELECT note FROM agro_product_moderation WHERE product_id=? AND action_code='suspender' ORDER BY id DESC LIMIT 1",[$id])->fetchColumn(); if($reason): ?><br><strong>Motivo:</strong> <?= e($reason) ?><?php endif; ?></div><?php endif;
if($error): ?><div class="agro-alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
<section class="agro-panel"><h2>Seu anúncio</h2><p class="agro-muted">O produto fica associado à sua propriedade verificada e aparece somente nos municípios que você atende.</p><form method="post" enctype="multipart/form-data" class="agro-form"><?php csrf_field(); ?>
<div class="agro-grid"><label>Nome *<input name="name" required minlength="2" maxlength="120" value="<?= e($data['name']??'') ?>"></label>
<label>Descrição do produto<textarea name="description" maxlength="1000" rows="5" placeholder="Conte sobre o sabor, a produção, os ingredientes ou os cuidados de conservação."><?= e($data['description']??'') ?></textarea></label>
<label>Categoria *<select name="category"><?php foreach(['Cestas','Folhas','Frutas','Legumes','Mel','Ovos','Temperos','Laticínios','Panificados','Tubérculos','Outros'] as $cat): ?><option value="<?= e($cat) ?>" <?= ($data['category']??'')===$cat?'selected':'' ?>><?= e($cat) ?></option><?php endforeach; ?></select></label>
<label>Unidade de venda *<input name="unit" maxlength="40" required placeholder="Ex.: bandeja 500 g" value="<?= e($data['unit']??'') ?>"></label><label>Preço (R$) *<input name="price" inputmode="decimal" required placeholder="12,90" value="<?= e($price) ?>"></label>
<label>Quantidade em estoque *<input type="number" name="stock" min="0" max="1000000" required value="<?= e($data['stock']??0) ?>"></label><label>Validade (opcional)<input type="date" name="expires_on" value="<?= e($data['expires_on']??'') ?>"></label>
<label>Foto do produto (JPG, PNG ou WebP, até 4 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label></div>
<label class="agro-check"><input type="checkbox" name="active" value="1" <?= (isset($data['active'])&&$data['active'])||(!$p&&$_SERVER['REQUEST_METHOD']!=='POST')?'checked':'' ?>> Mostrar produto no catálogo enquanto houver estoque e validade</label>
<button class="agro-btn" type="submit">Salvar anúncio →</button><a class="agro-btn agro-secondary" href="agricultor.php">Cancelar</a></form></section>
<?php agro_foot(); ?>
