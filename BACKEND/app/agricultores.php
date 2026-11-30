<?php
declare(strict_types=1);
// Camada de domínio do Marketplace AgroLink. Usa o MESMO MySQL da loja.
require_once __DIR__.'/profile.php';

function agro_user_or_redirect(): array {
    $user=current_customer();
    if (!$user) {
        $page=basename($_SERVER['SCRIPT_NAME'] ?? 'agricultor.php');
        $next=$page==='perfil-agricultor.php'?'perfil-agricultor.php':'agricultor.php';
        redirect('conta.php?next='.rawurlencode($next));
    }
    return $user;
}
function agro_profile_for(int $userId): ?array {
    $row=query('SELECT f.*,c.name AS city_name,r.name AS region_name FROM agro_farmer_profiles f JOIN agro_cities c ON c.ibge_code=f.city_ibge JOIN agro_regions r ON r.id=c.region_id WHERE f.user_id=?',[$userId])->fetch();
    return $row ?: null;
}
function agro_cities(): array {
    return query('SELECT c.ibge_code,c.name,c.region_id,r.name AS region_name FROM agro_cities c JOIN agro_regions r ON r.id=c.region_id ORDER BY r.name,c.name')->fetchAll();
}
function agro_valid_city($code): int {
    if (!is_string($code) && !is_int($code)) throw new DomainException('Selecione um município válido do RS.');
    $code=integer($code,1000000,9999999);
    if (!query('SELECT 1 FROM agro_cities WHERE ibge_code=? AND uf=?',[$code,'RS'])->fetchColumn()) throw new DomainException('Município não cadastrado. Importe os municípios do IBGE antes de prosseguir.');
    return $code;
}
function agro_delivery_codes(array $data,int $homeCity): array {
    $requested=$data['delivery_cities'] ?? [];
    if (!is_array($requested) || count($requested)>497) throw new DomainException('Seleção de municípios inválida.');
    $codes=[$homeCity];
    foreach ($requested as $value) $codes[]=agro_valid_city($value);
     $codes=array_values(array_unique($codes));
    if (count($codes)>35) throw new DomainException('Informe até 35 municípios atendidos, incluindo a cidade da propriedade.');
    return $codes;
}
function agro_document_type(array $data): string {
    $v=field($data,'document_type',3,20);
    if (!in_array($v,['caf','dap','outro','nao_informado'],true)) throw new DomainException('Documento inválido.');
    return $v;
}
function agro_save_profile(array $user,array $data): void {
    if (!in_array($user['member_type'],['Produtor(a) rural','Agricultor(a) familiar'],true))
        throw new DomainException('Na sua conta, altere o tipo de filiação para Agricultor(a) familiar ou Produtor(a) rural.');
    $farm=field($data,'farm_name',3,120);
    $public=field($data,'public_name',3,120);
    $bio=field($data,'bio',20,2000);
    $city=agro_valid_city($data['city_ibge'] ?? null);
    $neighborhood=field($data+['neighborhood'=>''],'neighborhood',0,100);
    $mode=field($data,'delivery_mode',5,10);
    if (!in_array($mode,['entrega','retirada','ambos'],true)) throw new DomainException('Selecione a modalidade de atendimento.');
    $docType=agro_document_type($data);
    $doc=field($data+['document_reference'=>''],'document_reference',0,100);
    if (!in_array($data['family_declaration'] ?? '', ['1',1],true)) throw new DomainException('Confirme a declaração de atividade familiar.');
    if (!in_array($data['data_consent'] ?? '', ['1',1],true)) throw new DomainException('Confirme o uso dos dados para análise do cadastro.');
    $areas=agro_delivery_codes($data,$city);
    db()->beginTransaction();
    try {
        $old=query('SELECT * FROM agro_farmer_profiles WHERE user_id=? FOR UPDATE',[$user['id']])->fetch();
        if ($old && $old['verification_status']==='suspenso') throw new DomainException('Esta conta está suspensa. Entre em contato com a equipe AgroLink.');
        if ($old) {
            $previousAreas=array_map('intval',query('SELECT city_ibge FROM agro_delivery_areas WHERE profile_id=? ORDER BY city_ibge',[$old['id']])->fetchAll(PDO::FETCH_COLUMN));
            $newAreas=$areas; sort($newAreas); sort($previousAreas);
            // Mudança de dados verificados exige nova revisão; mudança apenas editorial não invalida aprovação.
            $critical=((int)$old['city_ibge']!==$city || $old['farm_name']!==$farm || $old['public_name']!==$public || $old['neighborhood']!==$neighborhood || $old['document_type']!==$docType || $old['document_reference']!==$doc || $old['delivery_mode']!==$mode || $newAreas!==$previousAreas);
            $status=($critical || $old['verification_status']==='recusado')?'pendente':$old['verification_status'];
            query('UPDATE agro_farmer_profiles SET farm_name=?,public_name=?,bio=?,city_ibge=?,neighborhood=?,delivery_mode=?,document_type=?,document_reference=?,family_declaration=1,verification_status=?,reviewed_by=IF(?=\'pendente\',NULL,reviewed_by),reviewed_at=IF(?=\'pendente\',NULL,reviewed_at) WHERE id=?',[$farm,$public,$bio,$city,$neighborhood,$mode,$docType,$doc,$status,$status,$status,$old['id']]);
            $id=(int)$old['id'];
        } else {
            $slug='produtor-'.$user['id'].'-'.bin2hex(random_bytes(4));
            query('INSERT INTO agro_farmer_profiles(user_id,slug,farm_name,public_name,bio,city_ibge,neighborhood,delivery_mode,document_type,document_reference,family_declaration) VALUES(?,?,?,?,?,?,?,?,?,?,1)',[$user['id'],$slug,$farm,$public,$bio,$city,$neighborhood,$mode,$docType,$doc]);
            $id=(int)db()->lastInsertId();
        }
        query('DELETE FROM agro_delivery_areas WHERE profile_id=?',[$id]);
        foreach ($areas as $code) query('INSERT INTO agro_delivery_areas(profile_id,city_ibge) VALUES(?,?)',[$id,$code]);
        db()->commit();
    } catch(Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
}
function agro_status_label(string $status): string {
    return ['pendente'=>'Aguardando avaliação','aprovado'=>'Verificado pelo AgroLink','recusado'=>'Revisão necessária','suspenso'=>'Conta suspensa'][$status] ?? $status;
}
function agro_review(int $profileId,string $decision,string $note,int $adminId): void {
    if (!in_array($decision,['aprovado','recusado','suspenso','pendente'],true)) throw new DomainException('Decisão inválida.');
    if (in_array($decision,['recusado','suspenso'],true) && mb_safe_len(trim($note))<10)
        throw new DomainException('Explique o motivo em pelo menos 10 caracteres.');
    if (mb_safe_len($note)>1000) throw new DomainException('Motivo muito longo.');
    db()->beginTransaction();
    try {
        $p=query('SELECT verification_status,family_declaration FROM agro_farmer_profiles WHERE id=? FOR UPDATE',[$profileId])->fetch();
        if (!$p) throw new DomainException('Solicitação não encontrada.');
        if ($decision==='aprovado' && !(int)$p['family_declaration']) throw new DomainException('Declaração da atividade familiar ausente.');
        query('UPDATE agro_farmer_profiles SET verification_status=?,review_notes=?,reviewed_by=?,reviewed_at=NOW() WHERE id=?',[$decision,trim($note),$adminId,$profileId]);
        query('INSERT INTO agro_verification_history(profile_id,admin_id,old_status,new_status,note) VALUES(?,?,?,?,?)',[$profileId,$adminId,$p['verification_status'],$decision,trim($note)]);
        db()->commit();
    } catch(Throwable $e) { if(db()->inTransaction())db()->rollBack(); throw $e; }
}
function mb_safe_len(string $value): int { return function_exists('mb_strlen')?mb_strlen($value,'UTF-8'):strlen($value); }

function agro_price_cents(array $data): int {
    $price=str_replace(',','.',field($data,'price',1,12));
    if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/D',$price)) throw new DomainException('Preço inválido (ex.: 12,90).');
    [$major,$fraction]=array_pad(explode('.',$price,2),2,'');
    $cents=(int)$major*100+(int)str_pad($fraction,2,'0');
    if ($cents<1) throw new DomainException('O preço deve ser maior que zero.');
    return $cents;
}
function agro_image_upload(?array $upload, string $previous): string {
    if (!$upload || ($upload['error'] ?? UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return $previous;
    if (($upload['error'] ?? null)!==UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) throw new DomainException('Falha no upload da foto.');
    if (($upload['size'] ?? 0)<1 || $upload['size']>4*1024*1024) throw new DomainException('A foto deve ter no máximo 4 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($allowed[$mime]) || !@getimagesize($upload['tmp_name'])) throw new DomainException('Envie uma imagem JPG, PNG ou WebP válida.');
    $dir=dirname(__DIR__,2).'/img/produtos';
    if (!is_dir($dir) && !mkdir($dir,0755,true)) throw new RuntimeException('Pasta de imagens indisponível.');
    $filename='agro-'.bin2hex(random_bytes(16)).'.'.$allowed[$mime];
    if (!move_uploaded_file($upload['tmp_name'],$dir.'/'.$filename)) throw new RuntimeException('Não foi possível armazenar a foto.');
    return 'img/produtos/'.$filename;
}
function agro_save_product(array $owner,array $data,int $id,?array $upload): int {
    if ($owner['verification_status']!=='aprovado') throw new DomainException('Sua loja precisa estar aprovada para publicar produtos.');
    $name=field($data,'name',2,120);
    $description=field($data+['description'=>''],'description',0,4000);
    $category=field($data,'category',2,60);
    if (!in_array($category,['Cestas','Folhas','Frutas','Legumes','Mel','Ovos','Temperos','Laticínios','Panificados','Tubérculos','Outros'],true)) throw new DomainException('Categoria inválida.');
    $unit=field($data,'unit',1,40);
    $cents=agro_price_cents($data);
    $stock=integer($data['stock'] ?? null,0,1000000);
    $expires=field($data+['expires_on'=>''],'expires_on',0,10);
    if ($expires!=='') {
        $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$expires);
        if (!$dt || $dt->format('Y-m-d')!==$expires) throw new DomainException('Data de validade inválida.');
    }
    $active=isset($data['active'])?1:0;
    db()->beginTransaction();
    try {
        $verified=query('SELECT f.*,c.name AS city_name FROM agro_farmer_profiles f JOIN agro_cities c ON c.ibge_code=f.city_ibge WHERE f.id=? FOR UPDATE',[$owner['id']])->fetch();
        if (!$verified || $verified['verification_status']!=='aprovado') throw new DomainException('Sua loja precisa estar aprovada para publicar produtos.');
        $owner=$verified;
        $old=null;
        if ($id) {
            $old=query('SELECT * FROM products WHERE id=? AND agro_profile_id=? FOR UPDATE',[$id,$owner['id']])->fetch();
            if (!$old) throw new DomainException('Produto não encontrado na sua loja.');
            if (($old['expires_on'] ?? '')!==$expires) {
                $open=query("SELECT 1 FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.product_id=? AND o.status NOT IN ('cancelado','concluido') LIMIT 1",[$id])->fetch();
                if ($open) throw new DomainException('Há pedidos abertos. Cadastre um novo lote para alterar a validade.');
            }
        }
        $image=agro_image_upload($upload,$old['image'] ?? 'BACKEND/img/produto-placeholder.svg');
        // O nome e o município do produtor são determinados pelo perfil verificado, não pelo formulário.
        if ($id) {
            query('UPDATE products SET name=?,description=?,category=?,producer=?,location=?,unit=?,price_cents=?,stock=?,image=?,expires_on=?,active=? WHERE id=? AND agro_profile_id=?',[$name,$description,$category,$owner['farm_name'],$owner['city_name'],$unit,$cents,$stock,$image,$expires?:null,$active,$id,$owner['id']]);
        } else {
            query('INSERT INTO products(name,description,category,producer,location,unit,price_cents,stock,min_stock,image,expires_on,active,agro_profile_id) VALUES(?,?,?,?,?,?,?,?,5,?,?,?,?)',[$name,$description,$category,$owner['farm_name'],$owner['city_name'],$unit,$cents,$stock,$image,$expires?:null,$active,$owner['id']]);
            $id=(int)db()->lastInsertId();
        }
        $delta=$stock-(int)($old['stock'] ?? 0);
        if ($delta!==0) query('INSERT INTO stock_movements(product_id,type,quantity,balance_after,reason) VALUES(?,?,?,?,?)',[$id,$delta>0?'ajuste_entrada':'ajuste_saida',$delta,$stock,'Ajuste pelo agricultor (portal)']);
        db()->commit(); return $id;
    } catch(Throwable $e) { if(db()->inTransaction()) db()->rollBack(); throw $e; }
}
