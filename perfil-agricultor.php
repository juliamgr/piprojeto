<?php
declare(strict_types=1);
require __DIR__.'/BACKEND/app/agro-entry.php';
$user=agro_user_or_redirect();
$profile=agro_profile_for((int)$user['id']);
$error='';
$eligible=in_array($user['member_type'],['Produtor(a) rural','Agricultor(a) familiar'],true);
$canEdit=$eligible && (!$profile || $profile['verification_status']!=='suspenso');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try { csrf_check(); agro_save_profile($user,$_POST); $_SESSION['agro_flash']='Perfil enviado. Confira a situação da verificação na visão geral.'; redirect('agricultor.php'); }
    catch(DomainException $e){$error=$e->getMessage();}
    catch(Throwable $e){error_log((string)$e);$error='Não foi possível salvar. Importe o SQL do Marketplace e confira a conexão.';}
}
try { $cities=agro_cities(); } catch(Throwable $e) { error_log((string)$e); $cities=[]; $error=$error?:'Importe o SQL do Marketplace para cadastrar municípios.'; }
$selected=$profile?query('SELECT city_ibge FROM agro_delivery_areas WHERE profile_id=?',[$profile['id']])->fetchAll(PDO::FETCH_COLUMN):[];
$values=$_SERVER['REQUEST_METHOD']==='POST'?array_filter($_POST,'is_string'):($profile??[]);
if (!$profile && $_SERVER['REQUEST_METHOD']!=='POST') {
    foreach ($cities as $city) { if (strcasecmp(trim((string)$user['city']),$city['name'])===0) { $values['city_ibge']=$city['ibge_code']; break; } }
    $values['neighborhood']=$user['neighborhood']??'';
}
$groups=[]; foreach($cities as $city) $groups[$city['region_name']][]=$city;
$coverage=$_SERVER['REQUEST_METHOD']==='POST'?($_POST['delivery_cities']??[]):$selected;
if(!is_array($coverage))$coverage=[];
$coverage=array_map('strval',array_filter($coverage,static fn($v)=>is_string($v)||is_int($v)));
$home=(string)($values['city_ibge']??'');
agro_head($profile?'Minha filiação':'Solicitar filiação de agricultor',$profile);
if ($error): ?><div class="agro-alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if(!in_array($user['member_type'],['Produtor(a) rural','Agricultor(a) familiar'],true)): ?><div class="agro-alert error">Sua filiação atual é <strong><?= e($user['member_type']) ?></strong>. Altere para agricultor/produtor em <a href="conta.php">Minha conta</a> antes de solicitar verificação.</div><?php endif; ?>
<?php if($profile && $profile['verification_status']==='suspenso'): ?><div class="agro-alert error">Conta suspensa. Entre em contato com a equipe AgroLink para solicitar uma revisão.</div><?php endif; ?>
<section class="agro-panel"><h2>Cadastro da propriedade</h2><p class="agro-muted">Após a análise pela equipe, sua loja poderá receber o selo <strong>Verificado pelo AgroLink</strong>. Isso indica uma revisão interna do cadastro, não uma certificação orgânica ou governamental.</p>
<?php if($profile && $profile['verification_status']==='aprovado'): ?><p class="agro-muted">Mudanças nos dados verificados (incluindo municípios atendidos) enviam a loja para nova análise e pausam os anúncios até a aprovação.</p><?php endif; ?>
<form method="post" class="agro-form"><?php csrf_field(); ?>
<fieldset class="agro-profile-fields" <?= !$canEdit?'disabled':'' ?>>
<div class="agro-grid"><label>Nome da propriedade / marca *<input name="farm_name" required maxlength="120" minlength="3" value="<?= e($values['farm_name']??'') ?>"></label><label>Nome público do responsável *<input name="public_name" required maxlength="120" minlength="3" value="<?= e($values['public_name']??$user['name']) ?>"></label>
<label>Município da propriedade (RS) *<select name="city_ibge" id="farm-city" required><option value="">Selecione</option><?php foreach($groups as $region=>$group): ?><optgroup label="<?= e($region) ?>"><?php foreach($group as $city): ?><option value="<?= (int)$city['ibge_code'] ?>" data-region="<?= e($region) ?>" <?= $home===(string)$city['ibge_code']?'selected':'' ?>><?= e($city['name']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select><small id="farm-region" role="status"></small></label>
<label>Bairro / localidade (público, opcional)<input name="neighborhood" maxlength="100" value="<?= e($values['neighborhood']??'') ?>"></label>
<label>Consultar cidade pelo CEP (opcional)<input id="farm-cep" inputmode="numeric" maxlength="9" placeholder="00000-000"><button class="agro-btn agro-secondary" id="farm-cep-button" type="button">Identificar município</button><small id="farm-cep-status" role="status">O CEP não será armazenado neste perfil público.</small></label>
<label>Forma de atendimento *<select name="delivery_mode"><option value="retirada" <?= ($values['delivery_mode']??'')==='retirada'?'selected':'' ?>>Retirada combinada</option><option value="entrega" <?= ($values['delivery_mode']??'')==='entrega'?'selected':'' ?>>Entrega local</option><option value="ambos" <?= ($values['delivery_mode']??'')==='ambos'?'selected':'' ?>>Entrega e retirada</option></select></label>
<label>Documento de referência (opcional)<select name="document_type"><?php foreach(['nao_informado'=>'Não informado','caf'=>'CAF','dap'=>'DAP','outro'=>'Outro documento'] as $v=>$label): ?><option value="<?= $v ?>" <?= ($values['document_type']??'nao_informado')===$v?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
<label>Identificador do documento (opcional, não público)<input name="document_reference" maxlength="100" autocomplete="off" value="<?= e($values['document_reference']??'') ?>"></label></div>
<label>Apresente sua produção *<textarea name="bio" required minlength="20" maxlength="2000" rows="5" placeholder="O que sua família produz? Como é o processo de cultivo?"><?= e(trim($values['bio']??'')) ?></textarea></label>
<fieldset class="agro-coverage" id="farm-coverage">
<legend>Municípios atendidos</legend>
<p class="agro-muted">Marque as cidades onde você realmente consegue atender. A cidade da propriedade é incluída automaticamente. Limite: 35 municípios no total.</p>
<div class="agro-coverage-tools" hidden id="coverage-tools">
<label>Buscar município<input type="search" id="coverage-search" placeholder="Ex.: Pelotas" autocomplete="off"></label>
<label>Filtrar por região<select id="coverage-region"><option value="">Todas as regiões</option><?php foreach($groups as $region=>$group): ?><option value="<?= e($region) ?>"><?= e($region) ?></option><?php endforeach; ?></select></label>
<div class="agro-coverage-actions"><button type="button" class="agro-btn agro-secondary" id="coverage-add">Marcar resultados</button><button type="button" class="agro-btn agro-secondary" id="coverage-clear">Limpar seleção</button></div>
</div>
<p id="coverage-count" class="agro-coverage-count" role="status" aria-live="polite"></p>
<div class="agro-coverage-list">
<?php foreach($groups as $region=>$group): ?><section class="agro-coverage-group" data-region="<?= e($region) ?>"><h3><?= e($region) ?></h3><div class="agro-coverage-grid">
<?php foreach($group as $city): $code=(string)$city['ibge_code']; ?><label class="agro-city-option" data-name="<?= e($city['name']) ?>"><input type="checkbox" name="delivery_cities[]" value="<?= e($code) ?>" <?= in_array($code,$coverage,true)||$code===$home?'checked':'' ?>><span><?= e($city['name']) ?><small class="agro-home-tag" hidden>Origem • incluída</small></span></label><?php endforeach; ?>
</div></section><?php endforeach; ?>
<p id="coverage-empty" hidden>Nenhum município encontrado.</p>
</div>
<small>Se sua cidade não aparecer, solicite à equipe AgroLink a inclusão da lista completa de municípios.</small>
</fieldset>
<label class="agro-check"><input type="checkbox" name="family_declaration" value="1" required <?= ($values['family_declaration']??0)?'checked':'' ?>> Declaro que exerço atividade vinculada à agricultura familiar e que os dados informados são verdadeiros.</label>
<label class="agro-check"><input type="checkbox" name="data_consent" value="1" required> Autorizo o AgroLink a usar os dados fornecidos para analisar a filiação, verificar o cadastro e exibir apenas as informações públicas da loja.</label>
<button class="agro-btn" type="submit" <?= !$cities||!$canEdit?'disabled':'' ?>><?= $profile?'Salvar perfil / solicitar reanálise':'Enviar para verificação' ?> →</button></fieldset></form></section>
<script src="agricultor-perfil.js" defer></script>
<?php agro_foot(); ?>
