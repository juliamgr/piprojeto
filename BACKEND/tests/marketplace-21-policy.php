<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/../app/marketplace-admin.php';
require __DIR__.'/../app/inventory.php';
$base=['agro_moderation_status'=>'normal','agro_profile_id'=>1,'verification_status'=>'aprovado','active'=>1,'expires_on'=>null,'stock'=>5,'has_coverage'=>1];
$cases=[['publicado',[]],['sem_vinculo',['agro_profile_id'=>null]],['arquivado',['agro_profile_id'=>null,'agro_moderation_status'=>'arquivado']],['suspenso',['agro_moderation_status'=>'suspenso','active'=>1]],['loja_indisponivel',['verification_status'=>'pendente']],['oculto',['active'=>0]],['vencido',['expires_on'=>'2000-01-01']],['sem_estoque',['stock'=>0]],['sem_cobertura',['has_coverage'=>0]]];
foreach($cases as [$expected,$diff]){if(marketplace_status(array_replace($base,$diff))!==$expected)throw new RuntimeException('Estado incorreto: '.$expected);echo "OK $expected\n";}
foreach([fn()=>save_product([],0),fn()=>move_stock(1,[])] as $fn){try{$fn();throw new RuntimeException('Mutação antiga permitida');}catch(DomainException $e){echo "OK mutação antiga bloqueada\n";}}
