<?php
declare(strict_types=1);
require_once __DIR__.'/product-coverage.php';
// A cidade vem da seleção do consumidor. O filtro de cobertura também é imposto no checkout.
function public_products(string $deliveryCity='Porto Alegre', ?int $productId=null): array {
    global $config;
    $city=trim($deliveryCity);
    if ($city==='' || strlen($city)>110) return [];
    $cityRow=query('SELECT ibge_code FROM agro_cities WHERE name=? AND uf=? LIMIT 1',[$city,'RS'])->fetch();
    if(!$cityRow) return [];
    $idFilter=$productId===null?'':' AND p.id=?';
    $params=[(int)$cityRow['ibge_code']];
    if($productId!==null) $params[]=$productId;
    $rows=query("SELECT p.*,f.slug AS seller_slug,f.id AS seller_id,f.farm_name AS seller_name,c.name AS seller_city
        FROM products p
        JOIN agro_farmer_profiles f ON f.id=p.agro_profile_id
        JOIN agro_cities c ON c.ibge_code=f.city_ibge
        WHERE p.active=1 AND p.stock>0 AND (p.expires_on IS NULL OR p.expires_on>=CURRENT_DATE)
        AND p.agro_moderation_status='normal' AND f.verification_status='aprovado' AND EXISTS(
                 SELECT 1 FROM agro_delivery_areas da WHERE da.profile_id=f.id AND da.city_ibge=?)
        {$idFilter} ORDER BY p.name,p.id",$params)->fetchAll();
    $legacyPath=strpos($_SERVER['SCRIPT_NAME'] ?? '','/FRONT-AGROLINK/')!==false?'../':'';
    return array_map(static function($p) use($legacyPath){
        $image=(string)($p['image']??'');
        if (!preg_match('~^img/[a-zA-Z0-9_/-]+\.(jpg|jpeg|png|webp|gif|svg)$~D',$image)) $image='BACKEND/img/produto-placeholder.svg';
        return [
          'id'=>(int)$p['id'], 'name'=>$p['name'],'category'=>$p['category'],
          'producer'=>$p['seller_name'],'location'=>$p['seller_city'],'unit'=>$p['unit'],
          'price'=>(int)$p['price_cents']/100, 'stock'=>(int)$p['stock'],
          'image'=>$legacyPath.$image, 'imagePosition'=>'center','badge'=>$p['badge'],
          'sellerId'=>$p['seller_id']===null?null:(int)$p['seller_id'],
          'sellerSlug'=>$p['seller_slug']??null,'verified'=>$p['seller_id']!==null,
        ];
    },$rows);
}
