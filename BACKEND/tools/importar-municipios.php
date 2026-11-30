<?php
declare(strict_types=1);
// CLI ONLY. Executar: php BACKEND/tools/importar-municipios.php [arquivo_ibge.json]
// Atualiza localmente os 497 municípios do RS com o identificador IBGE.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Somente CLI.'); }
require __DIR__.'/../app/bootstrap.php';
$source=$argv[1]??'';
$url='https://servicodados.ibge.gov.br/api/v1/localidades/estados/43/municipios';
if ($source!=='') $json=@file_get_contents($source);
else {
    $context=stream_context_create(['http'=>['timeout'=>25,'header'=>"Accept: application/json\r\nUser-Agent: AgroLink-Geografia/1.0\r\n"]]);
    $json=@file_get_contents($url,false,$context);
}
if (!is_string($json) || strlen($json)<5000) { fwrite(STDERR,"Falha no download. Salve o JSON da API IBGE em arquivo e passe o caminho como argumento.\n");exit(1); }
try { $items=json_decode($json,true,512,JSON_THROW_ON_ERROR); }
catch(JsonException $e){fwrite(STDERR,"Resposta JSON inválida.\n");exit(1);}
if (!is_array($items) || count($items)<490) {fwrite(STDERR,"Lista incompleta; nada foi importado.\n");exit(1);}
function assign_agro_region(string $city,string $immediate,string $intermediate): int {
    // Regionalização comercial AgroLink baseada nas regiões intermediárias do IBGE.
    // Litoral Norte recebe exceção para as regiões imediatas costeiras.
    if (in_array($immediate,['Torres','Osório','Tramandaí','Capão da Canoa'],true) || in_array($city,['Torres','Tramandaí','Imbé','Capão da Canoa','Osório','Xangri-lá','Arroio do Sal','Cidreira','Balneário Pinhal','Mostardas','Terra de Areia','Maquiné','Três Cachoeiras','Três Forquilhas'],true)) return 3;
    $norm=function_exists('iconv')?iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$intermediate):$intermediate;
    $norm=strtolower($norm?:$intermediate);
    if (str_contains($norm,'caxias'))return 2;
    if (str_contains($norm,'pelotas'))return 5;
    if (str_contains($norm,'santa maria'))return 7;
    if (str_contains($norm,'uruguaiana'))return 6;
    if (str_contains($norm,'ijui'))return 9;
    if (str_contains($norm,'passo fundo'))return 4;
    if (str_contains($norm,'santa cruz')||str_contains($norm,'lajeado'))return 8;
    return 1; // Porto Alegre e municípios não reconhecidos: conferir e corrigir no painel SQL.
}
$rows=[];
foreach($items as $item){
    $code=(int)($item['id']??0);$name=$item['nome']??'';
    $immediate=$item['regiao-imediata']['nome']??'';
    $inter=$item['regiao-imediata']['regiao-intermediaria']['nome']??'';
    if($code<4300000 || $code>=4400000 || !is_string($name)|| $inter==='') {fwrite(STDERR,"Resposta IBGE inesperada para ".(string)$code.".\n");exit(1);}
    $rows[]=[$code,$name,assign_agro_region($name,$immediate,$inter)];
}
// Evita importação parcial. Dados preexistentes de produtores seguem preservados.
try {
    db()->beginTransaction();
    foreach($rows as $row)query('INSERT INTO agro_cities(ibge_code,name,uf,region_id) VALUES(?,? ,"RS",?) ON DUPLICATE KEY UPDATE name=VALUES(name),region_id=VALUES(region_id)', $row);
    db()->commit();
    echo 'Municípios do RS importados: '.count($rows).". Revise as regiões comerciais antes do lançamento.\n";
} catch(Throwable $e) {if(db()->inTransaction())db()->rollBack();fwrite(STDERR,"Falha no banco (revise a migração): ".$e->getMessage()."\n");exit(1);}
