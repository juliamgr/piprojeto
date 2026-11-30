<?php
declare(strict_types=1);
require __DIR__.'/BACKEND/app/public-market.php';
require_once __DIR__.'/BACKEND/app/farmer-favorites.php';
$city=market_city();$user=current_customer();
$rows=$user?query("SELECT f.id,f.slug,f.farm_name,f.public_name,c.name city_name,r.name region_name FROM agro_farmer_favorites v JOIN agro_farmer_profiles f ON f.id=v.profile_id JOIN agro_cities c ON c.ibge_code=f.city_ibge JOIN agro_regions r ON r.id=c.region_id WHERE v.user_id=? AND f.verification_status='aprovado' ORDER BY v.created_at DESC,f.id",[(int)$user['id']])->fetchAll():[];
market_head('Agricultores favoritos',$city,true);
?>
<section class="market-section-heading"><div><p class="market-kicker">MINHA REDE AGROLINK</p><h1>Agricultores favoritos</h1><p>Reencontre as propriedades que você gosta de acompanhar.</p></div></section>
<?php if(!$user): ?><section class="market-empty"><h2>Entre na sua conta</h2><p>Seus agricultores favoritos ficam salvos na sua conta AgroLink.</p><a class="market-primary" href="conta.php">Entrar</a></section><?php else: ?><div class="market-grid favorite-grid"><?php foreach($rows as $f): ?><article class="market-panel" data-saved-farmer>
    <div class="market-avatar" aria-hidden="true">
        <img width="72%" height="72%" src="img/market-avatar.svg">
    </div>
    <p class="market-kicker"><?= e($f['region_name']) ?></p>
    <h2><?= e($f['farm_name']) ?></h2><p><?= e($f['city_name']) ?> · <?= e($f['public_name']) ?></p>
    <span class="market-verified">✓ Verificado pelo AgroLink</span>
    <div class="market-actions"><a class="market-primary" href="<?= e(market_url('loja.php',['slug'=>$f['slug'],'city'=>$city])) ?>">Acessar loja →</a>
    <?php market_favorite_button((int)$f['id'],false); ?></div>
</article>
<?php endforeach; ?>
</div>
<section class="market-empty" id="favorites-empty" <?= $rows?'hidden':'' ?>>
    <h2>Nenhum agricultor favoritado</h2>
    <p>Explore a feira e salve as propriedades que quiser acompanhar.</p>
    <a class="market-primary" href="<?= e(market_url('index.html',['cidade'=>$city])) ?>#feira">Explorar feira</a>
</section>
<?php endif; ?>
<?php market_foot(); ?>
