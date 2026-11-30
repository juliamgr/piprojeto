<?php
declare(strict_types=1);
function marketplace_status(array $p): string {
    if ($p['agro_moderation_status']==='arquivado') return 'arquivado';
    if ($p['agro_profile_id']===null) return 'sem_vinculo';
    if ($p['agro_moderation_status']==='suspenso') return 'suspenso';
    if (($p['verification_status']??null)!=='aprovado') return 'loja_indisponivel';
    if (!(int)$p['active']) return 'oculto';
    if ($p['expires_on'] && $p['expires_on']<date('Y-m-d')) return 'vencido';
    if ((int)$p['stock']<=0) return 'sem_estoque';
    if (isset($p['has_coverage']) && !(int)$p['has_coverage']) return 'sem_cobertura';
    return 'publicado';
}
function marketplace_labels(): array {return ['publicado'=>'Publicado','sem_vinculo'=>'Sem propriedade','suspenso'=>'Suspenso','arquivado'=>'Arquivado','loja_indisponivel'=>'Loja não aprovada','oculto'=>'Oculto pelo produtor','vencido'=>'Vencido','sem_estoque'=>'Sem estoque','sem_cobertura'=>'Sem cobertura'];}
function marketplace_base_select(): string {return 'SELECT p.*,f.farm_name,f.verification_status,f.slug,c.name AS city_name,r.name AS region_name,EXISTS(SELECT 1 FROM agro_delivery_areas da WHERE da.profile_id=f.id) AS has_coverage FROM products p LEFT JOIN agro_farmer_profiles f ON f.id=p.agro_profile_id LEFT JOIN agro_cities c ON c.ibge_code=f.city_ibge LEFT JOIN agro_regions r ON r.id=c.region_id';}
function marketplace_action(int $id,string $action,string $note,?int $target=null): void {
    require_admin();
    if (empty($_SESSION['admin_id'])) throw new DomainException('Sessão administrativa necessária.');
    if(strlen(trim($note))<5 || strlen($note)>1000) throw new DomainException('Informe o motivo da ação (5 a 1000 caracteres).');
    db()->beginTransaction();
    try {
        $p=query('SELECT * FROM products WHERE id=? FOR UPDATE',[$id])->fetch();
        if(!$p) throw new DomainException('Anúncio não encontrado.');
        $before=$p['agro_moderation_status']; $after=$before; $oldOwner=$p['agro_profile_id']; $newOwner=$oldOwner;
        if($action==='suspender' && $oldOwner!==null && $before==='normal') $after='suspenso';
        elseif($action==='liberar' && $oldOwner!==null && $before==='suspenso') $after='normal';
        elseif($action==='arquivar' && $oldOwner===null && $before!=='arquivado') $after='arquivado';
        elseif($action==='vincular' && $oldOwner===null && $target!==null) {
            // Pedidos antigos são atribuídos pelo vínculo atual do produto: nunca transferi-los.
            if(query('SELECT 1 FROM order_items WHERE product_id=? LIMIT 1',[$id])->fetchColumn()) throw new DomainException('Este produto possui histórico de pedidos. Arquive-o e peça ao agricultor que crie um novo anúncio.');
            $f=query("SELECT f.id,f.farm_name,c.name AS city_name FROM agro_farmer_profiles f JOIN agro_cities c ON c.ibge_code=f.city_ibge WHERE f.id=? AND f.verification_status='aprovado' FOR UPDATE",[$target])->fetch();
            if(!$f) throw new DomainException('Selecione uma propriedade aprovada.');
            $newOwner=(int)$f['id']; $after='normal';
            // Não publicar nem transferir estoque fictício sem revisão do agricultor.
            // Preserva saldo e movimentos antigos; o agricultor deverá conferir antes de ativar.
            query('UPDATE products SET agro_profile_id=?,producer=?,location=?,active=0 WHERE id=?',[$newOwner,$f['farm_name'],$f['city_name'],$id]);
        } else throw new DomainException('Ação indisponível para este anúncio. Atualize a página.');
        query('UPDATE products SET agro_moderation_status=? WHERE id=?',[$after,$id]);
        if($action==='arquivar') query('UPDATE products SET active=0 WHERE id=?',[$id]);
        query('INSERT INTO agro_product_moderation(product_id,admin_id,action_code,previous_state,next_state,previous_profile_id,next_profile_id,note) VALUES(?,?,?,?,?,?,?,?)',[$id,(int)$_SESSION['admin_id'],$action,$before,$after,$oldOwner,$newOwner,trim($note)]);
        db()->commit();
    } catch(Throwable $err) {if(db()->inTransaction())db()->rollBack();throw $err;}
}
function marketplace_schema_ready(): bool {
    return (bool)query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='agro_moderation_status'")->fetchColumn() && (bool)query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='agro_product_moderation'")->fetchColumn();
}
function marketplace_admin_ready(): void {
    set_exception_handler(static function(Throwable $err): void {
        error_log((string)$err); http_response_code(503);
        page_start('Não foi possível carregar a central','inventory');
        echo '<section class="panel"><p>Confira a migração AgroLink 2.1 e o log do PHP. Nenhuma ação foi confirmada por esta tela.</p>';
        if (in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true) && empty($_SERVER['HTTP_X_FORWARDED_FOR']) && empty($_SERVER['HTTP_FORWARDED'])) {
            $info=$err instanceof PDOException?($err->errorInfo??[]):[];
            echo '<p><strong>Diagnóstico local:</strong> '.e(get_class($err).' | SQLSTATE '.($info[0]??'—').' | MySQL '.($info[1]??'—').' | '.basename($err->getFile()).':'.$err->getLine()).'</p>';
        }
        echo '</section>';page_end();
    });
    try {if(marketplace_schema_ready())return;}catch(Throwable $err){error_log((string)$err);}
    http_response_code(503);page_start('Atualização necessária','inventory');echo '<section class="panel"><h2>Instale a migração AgroLink 2.1</h2><p>Importe BACKEND/database/marketplace-2.1.sql no banco principal. Se já importou, confira a conexão e o log PHP.</p></section>';page_end();exit;
}
