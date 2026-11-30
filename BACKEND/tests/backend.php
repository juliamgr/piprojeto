<?php
// Teste de integração: somente banco vazio, separado e chamado agrolink_test.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
require __DIR__.'/../app/orders.php';
require __DIR__.'/../app/inventory.php';
require __DIR__.'/../app/catalog.php';
require __DIR__.'/../app/users.php';
require __DIR__.'/../app/profile.php';
require __DIR__.'/../app/delivery.php';
require __DIR__.'/../app/agricultores.php';
require __DIR__.'/../app/marketplace-admin.php';
function check(bool $ok,string $message): void { if(!$ok) throw new RuntimeException($message); echo "OK: $message\n"; }
function rejects(callable $fn,string $message): void {
    try { $fn(); } catch (DomainException $err) { if(db()->inTransaction()) db()->rollBack(); echo "OK: $message\n"; return; }
    throw new RuntimeException('Não rejeitou: '.$message);
}
try {
    if (query('SELECT DATABASE()')->fetchColumn()!=='agrolink_test') throw new RuntimeException('Configure AGROLINK_DSN para um banco separado chamado agrolink_test.');
    if (query('SHOW TABLES')->fetch()) throw new RuntimeException('O banco de teste precisa estar vazio. Use outro banco vazio chamado agrolink_test.');
    foreach (['schema.sql','agricultores-marketplace.sql','produtos-regioes.sql','produtos-perfis-favoritos.sql','marketplace-2.1.sql'] as $migration) {
        db()->exec(file_get_contents(__DIR__.'/../database/'.$migration));
    }
    query('INSERT INTO admins(name,email,password_hash) VALUES(?,?,?)',['Teste','test@example.com',password_hash('senha-de-teste-123',PASSWORD_DEFAULT)]);
    $_SESSION=['admin_id'=>(int)db()->lastInsertId(),'last_active'=>time()];
    $userData=['name'=>'Cliente Teste','email'=>'cliente@example.com','password'=>'senha-cliente-teste-123','password_confirmation'=>'senha-cliente-teste-123','privacy'=>'1','phone'=>'51999999999','member_type'=>'Consumidor(a)','city'=>'Porto Alegre','address'=>'Rua Exemplo, 123'];
    $_SESSION['user_id']=register_user($userData); $_SESSION['user_last_active']=time();
    update_customer($userData+['notes'=>'Dados de teste']);
    check(current_customer()['notes']==='Dados de teste','perfil salvo e recarregado do banco');
    $farmerId=register_user(array_replace($userData,['name'=>'Agricultor Teste','email'=>'agricultor@example.com','member_type'=>'Agricultor(a) familiar']));
    query("INSERT INTO agro_farmer_profiles(user_id,slug,farm_name,public_name,bio,city_ibge,family_declaration,verification_status) VALUES(?,?,?,?,?,4314902,1,'aprovado')",[$farmerId,'sitio-teste','Sítio Teste','Agricultor Teste','Propriedade para testes de integração.']);
    $farmer=agro_profile_for($farmerId);query('INSERT INTO agro_delivery_areas(profile_id,city_ibge) VALUES(?,4314902)',[$farmer['id']]);
    $productData=['name'=>'Alface','category'=>'Folhas','unit'=>'unidade','price'=>'4,50','stock'=>3,'active'=>1];
    $id=agro_save_product($farmer,$productData,0,null);
    query("INSERT INTO products(name,category,producer,location,unit,price_cents,stock) VALUES('Legado','Folhas','Produtor','Porto Alegre','unidade',450,3)");$legacy=(int)db()->lastInsertId();
    check(count(public_products())===1,'somente produto de propriedade verificada é publicado');
    rejects(fn()=>save_product([],0),'admin não pode cadastrar anúncios');
    marketplace_action($id,'suspender','Teste de suspensão');
    check(count(public_products())===0,'suspensão retira anúncio do catálogo');
    agro_save_product($farmer,$productData,$id,null);
    check(count(public_products())===0,'edição pelo produtor não remove suspensão');
    marketplace_action($id,'liberar','Correção verificada');
    check(count(public_products())===1,'liberação restaura disponibilidade');
    marketplace_action($legacy,'vincular','Autorização do responsável',(int)$farmer['id']);
    check((int)query('SELECT active FROM products WHERE id=?',[$legacy])->fetchColumn()===0,'transferência não publica automaticamente');
    check(count(public_products())===1,'transferido permanece oculto');
    $payload=['requestId'=>str_repeat('a',40),'customer'=>['name'=>'Cliente Teste','email'=>'cliente@example.com','phone'=>'51999999999','region'=>'Porto Alegre','address'=>'Rua Exemplo, 123'],'paymentMethod'=>'pix','items'=>[['productId'=>$id,'quantity'=>2]],'total'=>0.01];
    marketplace_action($id,'suspender','Teste de checkout suspenso');
    rejects(fn()=>create_order($payload),'checkout recusa anúncio suspenso');
    marketplace_action($id,'liberar','Correção verificada');
    $receipt=create_order($payload); $orderId=(int)query('SELECT id FROM orders WHERE code=?',[$receipt['code']])->fetchColumn();
    check($receipt['total']===18.9,'total e frete calculados no servidor, ignorando total do cliente');
    check((int)query('SELECT stock FROM products WHERE id=?',[$id])->fetchColumn()===1,'baixa de estoque na reserva');
    check(create_order($payload)===$receipt,'reenvio idempotente retorna o mesmo pedido');
    check((int)query('SELECT COUNT(*) FROM orders')->fetchColumn()===1,'reenvio não duplica pedido');
    $changed=$payload;$changed['items'][0]['quantity']=1;
    rejects(fn()=>create_order($changed),'mesma chave com conteúdo diferente rejeitada');
    $_SESSION['last_order']=0;$over=$payload;$over['requestId']=str_repeat('b',40);
    rejects(fn()=>create_order($over),'estoque insuficiente rejeitado');
    check((int)query('SELECT stock FROM products WHERE id=?',[$id])->fetchColumn()===1,'falha mantém estoque');
    $invalid=$over;$invalid['items'][0]['quantity']=-2;rejects(fn()=>create_order($invalid),'quantidade negativa rejeitada');
    $invalid=$over;$invalid['items'][]=$invalid['items'][0];rejects(fn()=>create_order($invalid),'itens duplicados rejeitados');
    save_delivery_estimate($orderId,['delivery_minutes'=>45]);
    check(query('SELECT estimated_at FROM order_delivery WHERE order_id=?',[$orderId])->fetchColumn()!==false,'previsão gravada no pedido');
    update_order($orderId,'confirmado','Teste');
    rejects(fn()=>update_order($orderId,'concluido','Teste'),'salto de status rejeitado');
    update_order($orderId,'cancelado','Teste');
    check((int)query('SELECT stock FROM products WHERE id=?',[$id])->fetchColumn()===3,'cancelamento devolve o estoque');
    rejects(fn()=>update_order($orderId,'cancelado','Teste'),'segundo cancelamento rejeitado');
    check((int)query('SELECT stock FROM products WHERE id=?',[$id])->fetchColumn()===3,'segundo cancelamento não duplica saldo');
    rejects(fn()=>move_stock($id,['type'=>'doacao','quantity'=>1,'reason'=>'Teste']),'admin não administra estoque');
    agro_save_product($farmer,array_replace($productData,['stock'=>2,'expires_on'=>date('Y-m-d',strtotime('-1 day'))]),$id,null);
    check(count(public_products())===0,'produto vencido não aparece no catálogo');
    rejects(fn()=>create_order($over),'produto vencido não pode ser pedido');
    check((int)query('SELECT COUNT(*) FROM agro_product_moderation WHERE product_id=?',[$id])->fetchColumn()===4,'histórico administrativo preservado');
    echo "Todos os testes passaram. O banco de teste foi mantido para inspeção.\n";
} catch (Throwable $err) {
    try { if(db()->inTransaction()) db()->rollBack(); } catch(Throwable $ignored) {}
    fwrite(STDERR,$err->getMessage()."\n"); exit(1);
}
