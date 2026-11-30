<?php
declare(strict_types=1);
require_once __DIR__.'/agro-entry.php';
function market_city(): string {
    $city=$_GET['city']??'Porto Alegre';
    return is_string($city)&&strlen($city)<=110&&trim($city)!==''?trim($city):'Porto Alegre';
}
function market_url(string $path,array $params=[]): string {return $path.($params?'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986):'');}
function market_image($image): string {return preg_match('~^img/[a-zA-Z0-9_/-]+\.(jpg|jpeg|png|webp|gif|svg)$~D',(string)$image)?(string)$image:'BACKEND/img/produto-placeholder.svg';}
function market_favorite_button(int $id,bool $label=true): void { ?>
<button type="button" class="farmer-favorite" data-favorite-farmer="<?= $id ?>" aria-pressed="false" aria-label="Favoritar agricultor"><span class="farmer-heart" aria-hidden="true">♡</span><?php if($label): ?><span class="farmer-favorite-label">Favoritar agricultor</span><?php endif; ?></button>
<?php }
function market_head(string $title,string $city,bool $favorites=false): void { ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($title) ?> | AgroLink</title><link rel="icon" href="favicon-32x32.png"><link rel="stylesheet" href="agricultor.css"><link rel="stylesheet" href="market-public.css"><script src="farmer-favorites.js" defer></script></head><body<?= $favorites?' data-favorites-page="true"':'' ?>><header class="market-header"><a href="<?= e(market_url('index.html',['cidade'=>$city])) ?>"><img src="img/agrolink-logo.png" alt="AgroLink"></a><nav><a href="<?= e(market_url('index.html',['cidade'=>$city])) ?>#feira">Feira</a><a href="<?= e(market_url('favoritos.php',['city'=>$city])) ?>">♡ Agricultores favoritos</a><a href="conta.php">Minha conta</a></nav></header><main class="market-shell"><p id="farmer-favorite-status" class="market-live" role="status" aria-live="polite"></p>
<?php }
function market_foot(): void { ?></main><footer class="market-footer">AgroLink · O campo mais perto de você.</footer></body></html><?php }
function market_not_found(string $title,string $message,string $city): void {http_response_code(404);market_head($title,$city);?><section class="market-empty"><h1><?= e($title) ?></h1><p><?= e($message) ?></p><a class="market-primary" href="<?= e(market_url('index.html',['cidade'=>$city])) ?>#feira">Voltar à feira</a></section><?php market_foot();exit;}
