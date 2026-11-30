<?php
declare(strict_types=1);
require __DIR__.'/BACKEND/app/agro-entry.php';
agro_stage('Consultar conta autenticada');
$user=agro_user_or_redirect();
agro_stage('Consultar perfil do agricultor');
$profile=agro_profile_for((int)$user['id']);

// Exclusão segura: nunca apaga pedidos ou movimentações de estoque.
// O identificador vem do formulário, mas a propriedade é validada no servidor.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        csrf_check();
        if (($_POST['action'] ?? '') !== 'delete_product') {
            throw new DomainException('Ação inválida.');
        }
        if (!$profile || $profile['verification_status'] !== 'aprovado') {
            throw new DomainException('Sua loja precisa estar aprovada para administrar anúncios.');
        }
        $id = integer($_POST['product_id'] ?? null, 1, 4294967295);
        agro_stage('Excluir produto do agricultor');
        db()->beginTransaction();
        // Revalida o perfil e trava o produto durante a decisão de exclusão.
        $owner = query('SELECT id, verification_status FROM agro_farmer_profiles WHERE id=? AND user_id=? FOR UPDATE', [$profile['id'], $user['id']])->fetch();
        if (!$owner || $owner['verification_status'] !== 'aprovado') {
            throw new DomainException('Sua loja não está liberada para esta operação.');
        }
        $product = query('SELECT id, name FROM products WHERE id=? AND agro_profile_id=? FOR UPDATE', [$id, $owner['id']])->fetch();
        if (!$product) {
            throw new DomainException('Produto não encontrado na sua loja.');
        }
        $hasOrders = (bool) query('SELECT 1 FROM order_items WHERE product_id=? LIMIT 1', [$id])->fetchColumn();
        $hasMovements = (bool) query('SELECT 1 FROM stock_movements WHERE product_id=? LIMIT 1', [$id])->fetchColumn();
        $hasModeration = (bool) query('SELECT 1 FROM agro_product_moderation WHERE product_id=? LIMIT 1', [$id])->fetchColumn();
        if ($hasOrders || $hasMovements || $hasModeration) {
            query('UPDATE products SET active=0 WHERE id=? AND agro_profile_id=?', [$id, $owner['id']]);
            $message = 'Anúncio retirado da feira. O histórico de pedidos, estoque e moderação foi preservado. Você pode encontrá-lo em Produtos ocultos.';
        } else {
            query('DELETE FROM products WHERE id=? AND agro_profile_id=?', [$id, $owner['id']]);
            $message = 'Produto excluído com sucesso.';
        }
        db()->commit();
        $_SESSION['agro_flash'] = $message;
    } catch (DomainException $error) {
        try { if (db()->inTransaction()) db()->rollBack(); } catch (Throwable $ignored) {}
        $_SESSION['agro_product_error'] = $error->getMessage();
    } catch (Throwable $error) {
        try { if (db()->inTransaction()) db()->rollBack(); } catch (Throwable $ignored) {}
        agro_log_error($error);
        $_SESSION['agro_product_error'] = 'Não foi possível excluir o produto. Nenhum histórico foi apagado. Tente novamente.';
        if (agro_local_diagnostics()) $_SESSION['agro_product_error'] .= ' (' . agro_error_summary($error) . ')';
    }
    redirect('agricultor.php');
}
$showHidden = ($_GET['produtos'] ?? '') === 'ocultos';
$productErrorMessage = $_SESSION['agro_product_error'] ?? '';
unset($_SESSION['agro_product_error']);
$products=[]; $orders=[]; $productsError=false; $ordersError=false; $localWarnings=[];
if ($profile) {
    agro_stage('Consultar produtos do agricultor');
    try {
        $products=query('SELECT id,name,price_cents,stock,active,expires_on,agro_moderation_status FROM products WHERE agro_profile_id=? ORDER BY id DESC',[$profile['id']])->fetchAll();
    } catch (Throwable $error) {
        agro_log_error($error); $productsError=true;
        if (agro_local_diagnostics()) $localWarnings[]='Produtos: '.agro_error_summary($error);
    }
    if ($profile['verification_status']==='aprovado') {
        agro_stage('Consultar pedidos do agricultor');
        try {
            $orders=query('SELECT o.id,o.code,o.status,o.created_at,o.customer_name,o.region,SUM(i.quantity*i.unit_price_cents) AS seller_total,COUNT(*) AS item_count FROM order_items i JOIN products p ON p.id=i.product_id JOIN orders o ON o.id=i.order_id WHERE p.agro_profile_id=? GROUP BY o.id,o.code,o.status,o.created_at,o.customer_name,o.region ORDER BY o.created_at DESC LIMIT 30',[$profile['id']])->fetchAll();
        } catch (Throwable $error) {
            agro_log_error($error); $ordersError=true;
            if (agro_local_diagnostics()) $localWarnings[]='Pedidos: '.agro_error_summary($error);
        }
    }
}
$hiddenCount = count(array_filter($products, fn($p) => !(int)$p['active']));
$listedProducts = array_values(array_filter($products, fn($p) => $showHidden ? !(int)$p['active'] : (bool)$p['active']));
agro_stage('Renderizar visão geral');
agro_head('Visão geral',$profile);
if ($productErrorMessage !== ''): ?><div class="agro-alert error" role="alert"><?= e($productErrorMessage) ?></div><?php endif;
if ($localWarnings): ?><div class="agro-alert error" role="alert"><strong>Diagnóstico local:</strong><pre style="white-space:pre-wrap"><?= e(implode("\n",$localWarnings)) ?></pre></div><?php endif;

if (!$profile): ?>
<section class="agro-hero"><span class="agro-tag">COMECE POR AQUI</span><h2>Sua produção merece ser vista.</h2><p>Crie seu perfil, informe sua propriedade e os municípios atendidos. A equipe AgroLink revisará a solicitação antes de liberar a publicação de produtos.</p><a class="agro-btn" href="perfil-agricultor.php">Solicitar filiação de agricultor →</a></section>
<?php else: ?>
<section class="agro-hero"><span class="agro-status <?= e($profile['verification_status']) ?>"><?= e(agro_status_label($profile['verification_status'])) ?></span><h2><?= e($profile['farm_name']) ?></h2><p><?= e($profile['city_name']) ?> · <?= e($profile['region_name']) ?>. <?= e($profile['public_name']) ?></p>
<?php if($profile['verification_status']!=='aprovado'): ?><p>Enquanto a avaliação estiver pendente, não será possível publicar produtos nem receber novos pedidos.</p><?php if($profile['review_notes']!==''): ?><div class="agro-alert"><strong>Orientação da equipe:</strong> <?= e($profile['review_notes']) ?></div><?php endif; ?><?php if($profile['verification_status']!=='suspenso'): ?><a class="agro-btn" href="perfil-agricultor.php">Revisar cadastro →</a><?php endif; ?><?php else: ?><div class="agro-actions"><a class="agro-btn" href="produto-agricultor.php">+ Anunciar produto</a><a class="agro-btn agro-secondary" href="loja.php?slug=<?= urlencode($profile['slug']) ?>">Ver minha loja</a></div><?php endif; ?></section>
<?php if($productsError || $ordersError): ?><div class="agro-alert error">Alguns dados estão temporariamente indisponíveis. O perfil continua acessível.</div><?php endif; ?><div class="agro-metrics"><article><strong><?= $productsError?'—':count($products) ?></strong><span>Produtos cadastrados</span></article><article><strong><?= $ordersError?'—':count($orders) ?></strong><span>Pedidos recentes</span></article><article><strong><?= $productsError?'—':(int)array_sum(array_map(fn($p)=>(int)$p['stock'],$products)) ?></strong><span>Unidades em estoque</span></article></div>
<?php if($profile['verification_status']==='aprovado'): ?>
<section class="agro-panel" id="meus-produtos"><div class="agro-panel-head"><h2>Meus produtos</h2><a href="produto-agricultor.php">Novo anúncio ↗</a></div>
<div class="agro-actions" aria-label="Filtrar meus produtos"><a class="agro-btn <?= $showHidden?'agro-secondary':'' ?>" href="agricultor.php#meus-produtos" <?= !$showHidden?'aria-current="page"':'' ?>>Anúncios ativos</a><a class="agro-btn <?= !$showHidden?'agro-secondary':'' ?>" href="agricultor.php?produtos=ocultos#meus-produtos" <?= $showHidden?'aria-current="page"':'' ?>>Produtos ocultos (<?= $hiddenCount ?>)</a></div>
<p class="agro-muted"><?= $showHidden?'Produtos retirados da feira. Edite um anúncio para reativá-lo.':'Anúncios ativos podem ficar indisponíveis por falta de estoque ou validade. Excluir retira o anúncio da feira; produtos com histórico de pedidos, estoque ou moderação são mantidos nos ocultos.' ?></p>
<div class="agro-scroll"><table><thead><tr><th>Produto</th><th>Preço</th><th>Estoque</th><th>Visibilidade</th><th>Ações</th></tr></thead><tbody>
<?php foreach($listedProducts as $p): ?><tr><td><?= e($p['name']) ?></td><td><?= brl($p['price_cents']) ?></td><td><?= (int)$p['stock'] ?></td><td><?= $p['agro_moderation_status']==='suspenso'?'Suspenso pela equipe':(!$p['active']?'Oculto':((int)$p['stock']<=0?'Sem estoque':(($p['expires_on'] && $p['expires_on']<date('Y-m-d'))?'Vencido':'Publicado'))) ?></td><td><div class="agro-actions" style="align-items:center;gap:12px"><a href="produto-agricultor.php?id=<?= (int)$p['id'] ?>">Editar</a>
<form method="post" action="agricultor.php" style="margin:0" onsubmit="return confirm('Excluir este produto? Se houver pedidos ou movimentações de estoque, o anúncio será apenas ocultado para preservar o histórico.');">
<?php csrf_field(); ?><input type="hidden" name="action" value="delete_product"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
<button type="submit" aria-label="Excluir <?= e($p['name']) ?>" style="font-weight:700;color:#a23434;background:#fff1f0;border:1px solid #efcbca;border-radius:8px;padding:6px 12px">Excluir</button></form></div></td></tr><?php endforeach; ?>
<?php if($productsError): ?><tr><td colspan="5">Não foi possível consultar os produtos agora.</td></tr><?php elseif(!$listedProducts): ?><tr><td colspan="5"><?= $showHidden?'Nenhum produto oculto.':'Nenhum anúncio ativo. Confira os produtos ocultos ou crie um novo anúncio.' ?></td></tr><?php endif; ?></tbody></table></div></section>
<section class="agro-panel"><h2>Pedidos que incluem meus produtos</h2><p class="agro-muted">Consulta de pedidos. A equipe AgroLink administra as mudanças de status nesta primeira versão. O valor abaixo corresponde aos seus itens, não representa pagamento confirmado.</p><div class="agro-scroll"><table><thead><tr><th>Pedido</th><th>Cliente</th><th>Município</th><th>Seus itens</th><th>Subtotal</th><th>Status</th></tr></thead><tbody><?php foreach($orders as $o): ?><tr><td><?= e($o['code']) ?><small><?= e($o['created_at']) ?></small></td><td><?= e($o['customer_name']) ?></td><td><?= e($o['region']) ?></td><td><?= (int)$o['item_count'] ?></td><td><?= brl($o['seller_total']) ?></td><td><?= e(statuses()[$o['status']] ?? $o['status']) ?></td></tr><?php endforeach; ?><?php if($ordersError): ?><tr><td colspan="6">Não foi possível consultar os pedidos agora.</td></tr><?php elseif(!$orders): ?><tr><td colspan="6">Nenhum pedido para seus produtos.</td></tr><?php endif; ?></tbody></table></div></section>
<?php endif; ?><?php endif; ?>
<?php agro_foot(); ?>
