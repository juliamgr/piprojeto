<?php
declare(strict_types=1);
function agro_head(string $title, ?array $profile=null): void { $page=basename($_SERVER['SCRIPT_NAME']??''); ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title><?= e($title) ?> — AgroLink</title><link rel="icon" href="img/agrolink-logo.png"><link rel="stylesheet" href="agricultor.css"></head><body>
<header class="agro-top"><a class="agro-brand" href="index.html"><img src="img/agrolink-logo.png" alt="AgroLink"></a><span class="agro-top-label">Portal da agricultura familiar</span><a class="agro-back" href="conta.php">Minha conta ↗</a></header>
<div class="agro-shell"><aside class="agro-side"><p class="agro-eyebrow">MINHA LOJA</p><a href="agricultor.php" <?= $page==='agricultor.php'?'aria-current="page"':'' ?>>Visão geral</a><a href="perfil-agricultor.php" <?= $page==='perfil-agricultor.php'?'aria-current="page"':'' ?>>Perfil e filiação</a><?php if($profile && $profile['verification_status']==='aprovado'): ?><a href="produto-agricultor.php">Adicionar produto</a><a href="loja.php?slug=<?= urlencode($profile['slug']) ?>">Ver loja pública</a><?php endif; ?><hr><a href="index.html">Voltar à feira</a></aside><main class="agro-main"><p class="agro-eyebrow">AGROLINK / AGRICULTORES</p><h1><?= e($title) ?></h1>
<?php if (!empty($_SESSION['agro_flash'])): $flash=$_SESSION['agro_flash']; unset($_SESSION['agro_flash']); ?><div class="agro-alert success" role="status"><?= e($flash) ?></div><?php endif; ?>
<?php }
function agro_foot(): void { ?></main></div><footer class="agro-footer">AgroLink • O campo mais perto de você</footer></body></html><?php }
